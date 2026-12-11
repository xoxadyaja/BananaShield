from io import BytesIO

from fastapi.testclient import TestClient
import httpx
import asyncio
import json
from PIL import Image, ImageDraw
import pytest

from app.main import app, TOKEN

client = TestClient(app)


def picture(size=(300, 300)):
    image = Image.new("RGB", size, "green")
    if min(size) >= 224:
        draw = ImageDraw.Draw(image)
        draw.rectangle((30, 30, 260, 260), outline="yellow", width=12)
        draw.line((20, 280, 280, 20), fill="black", width=8)
    buffer = BytesIO()
    image.save(buffer, "JPEG")
    return buffer.getvalue()


def request(scenario=None, size=(300, 300), analysis_mode="automatic"):
    data = {"analysis_mode": analysis_mode}
    if scenario:
        data["demo_scenario"] = scenario
    return client.post(
        "/api/v1/predict",
        headers={"X-AI-Token": TOKEN},
        data=data,
        files={"image": ("plant.jpg", picture(size), "image/jpeg")},
    )


def test_health_describes_one_four_class_model_with_automatic_area_analysis():
    payload = client.get("/health").json()
    assert payload["status"] == "ok"
    assert payload["architecture"] == "EfficientNet-B0"
    assert payload["supported_classes"] == [
        "banana_bunchy_top_disease",
        "black_sigatoka",
        "fusarium_wilt",
        "healthy_banana",
    ]
    assert payload["image_area_analysis"] == "automatic"


def test_uploaded_image_uses_automatic_area_analysis():
    response = request("fusarium_wilt")
    assert response.status_code == 200
    assert response.json()["predicted_class"] == "fusarium_wilt"
    assert response.json()["image_path"] == "auto_detected"
    assert response.json()["specific_view"] == "auto_detected"


def test_automatic_area_analysis_uses_the_shared_model_class_set():
    response = request("black_sigatoka")
    assert response.status_code == 200
    assert response.json()["predicted_class"] == "black_sigatoka"


def test_manual_area_override_is_rejected():
    assert request("healthy_banana", analysis_mode="manual").status_code == 422


def test_low_resolution_is_inconclusive():
    response = request(size=(100, 100))
    assert response.json()["decision_status"] == "inconclusive"


def test_detect_part_returns_the_strict_allowed_contract(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "mock")
    monkeypatch.setenv("PART_DETECTION_MOCK_SCENARIO", "Crown / Upper Leaves")
    response = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("plant.jpg", picture(), "image/jpeg")},
    )

    assert response.status_code == 200
    assert response.json() == {
        "is_banana_image": True,
        "part": "Crown / Upper Leaves",
        "usable": True,
        "message": "The primary banana plant view is Crown / Upper Leaves.",
        "success": True,
    }


def test_detect_part_can_block_a_non_banana_image(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "mock")
    monkeypatch.setenv("PART_DETECTION_MOCK_SCENARIO", "invalid_image")
    response = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("dog.jpg", picture(), "image/jpeg")},
    )

    assert response.status_code == 200
    assert response.json()["part"] == "Unknown"
    assert response.json()["is_banana_image"] is False
    assert response.json()["usable"] is False


def test_detect_part_rejects_unsupported_or_corrupted_files(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "mock")
    unsupported = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("plant.gif", b"GIF89a", "image/gif")},
    )
    corrupted = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("plant.jpg", b"not-an-image", "image/jpeg")},
    )

    assert unsupported.status_code == 422
    assert corrupted.status_code == 422


class FakeAsyncClient:
    def __init__(self, *, response=None, error=None, **_kwargs):
        self.response = response
        self.error = error

    async def __aenter__(self):
        return self

    async def __aexit__(self, *_args):
        return False

    async def post(self, *_args, **_kwargs):
        if self.error:
            raise self.error
        return self.response


def assert_provider_failure_contract(response):
    assert response.status_code == 503
    assert response.json() == {
        "success": False,
        "is_banana_image": False,
        "part": "Unknown",
        "usable": False,
        "message": "Image analysis is temporarily unavailable. Please try again.",
    }


def test_detect_part_converts_gemini_timeout_to_stable_failure(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "gemini")
    monkeypatch.setenv("GEMINI_API_KEY", "test-key")
    monkeypatch.setattr(
        "app.services.gemini_service.httpx.AsyncClient",
        lambda **kwargs: FakeAsyncClient(
            error=httpx.ReadTimeout("Gemini timed out", request=httpx.Request("POST", "https://example.test")),
            **kwargs,
        ),
    )

    response = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("plant.jpg", picture(), "image/jpeg")},
    )

    assert_provider_failure_contract(response)


def test_detect_part_retries_a_transient_gemini_503(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "gemini")
    monkeypatch.setenv("GEMINI_API_KEY", "test-key")
    monkeypatch.setenv("GEMINI_RETRY_ATTEMPTS", "2")
    monkeypatch.setenv("GEMINI_NETWORK_RETRY_ATTEMPTS", "2")
    monkeypatch.setenv("GEMINI_RETRY_INITIAL_DELAY_SECONDS", "0")
    request = httpx.Request("POST", "https://example.test")
    outcomes = [
        httpx.Response(503, request=request, json={"error": "overloaded"}),
        httpx.Response(
            200,
            request=request,
            json={
                "output_text": json.dumps({
                    "is_banana_image": True,
                    "part": "Leaf",
                    "usable": True,
                    "message": "The primary banana plant view is Leaf.",
                }),
            },
        ),
    ]

    class SequenceAsyncClient:
        async def __aenter__(self):
            return self

        async def __aexit__(self, *_args):
            return False

        async def post(self, *_args, **_kwargs):
            return outcomes.pop(0)

    monkeypatch.setattr(
        "app.services.gemini_service.httpx.AsyncClient",
        lambda **_kwargs: SequenceAsyncClient(),
    )

    from app.services.gemini_service import detect_part

    result = asyncio.run(detect_part(b"image", "image/jpeg"))

    assert result.part == "Leaf"
    assert result.usable is True
    assert outcomes == []


def test_detect_part_uses_generate_content_and_parses_its_candidate(monkeypatch):
    monkeypatch.setenv("PART_DETECTION_MODE", "gemini")
    monkeypatch.setenv("GEMINI_API_KEY", "test-key")
    monkeypatch.setenv("GEMINI_MODEL", "gemini-flash-lite-latest")
    monkeypatch.delenv("GEMINI_TRANSPORT", raising=False)
    monkeypatch.setenv("GEMINI_API_URL", "https://generativelanguage.googleapis.com/v1beta/interactions")
    request = httpx.Request("POST", "https://example.test")
    seen = {}

    class RecordingAsyncClient:
        async def __aenter__(self):
            return self

        async def __aexit__(self, *_args):
            return False

        async def post(self, url, **kwargs):
            seen["url"] = url
            seen["payload"] = kwargs["json"]
            return httpx.Response(
                200,
                request=request,
                json={"candidates": [{"content": {"parts": [{"text": json.dumps({
                    "is_banana_image": True,
                    "part": "Leaf",
                    "usable": True,
                    "message": "The primary banana plant view is Leaf.",
                })}]}}]},
            )

    monkeypatch.setattr(
        "app.services.gemini_service.httpx.AsyncClient",
        lambda **_kwargs: RecordingAsyncClient(),
    )

    from app.services.gemini_service import detect_part

    result = asyncio.run(detect_part(b"image", "image/jpeg"))

    assert result.part == "Leaf"
    assert ":generateContent" in seen["url"]
    assert seen["payload"]["contents"][0]["parts"][1]["inline_data"]["mime_type"] == "image/jpeg"


@pytest.mark.parametrize("status_code", [401, 500])
def test_detect_part_converts_gemini_http_errors_to_stable_failure(monkeypatch, status_code):
    monkeypatch.setenv("PART_DETECTION_MODE", "gemini")
    monkeypatch.setenv("GEMINI_API_KEY", "test-key")
    request = httpx.Request("POST", "https://example.test")
    rejected = httpx.Response(status_code, request=request, json={"error": "provider failure"})
    monkeypatch.setattr(
        "app.services.gemini_service.httpx.AsyncClient",
        lambda **kwargs: FakeAsyncClient(response=rejected, **kwargs),
    )

    response = client.post(
        "/detect-part",
        headers={"X-AI-Token": TOKEN},
        files={"file": ("plant.jpg", picture(), "image/jpeg")},
    )

    assert_provider_failure_contract(response)
