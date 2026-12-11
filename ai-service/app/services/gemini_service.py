import base64
import asyncio
import json
import os
import random
from typing import Any
from urllib.parse import quote

import httpx
from pydantic import ValidationError

from app.schemas.part_detection import GeminiPartDetection, PartDetectionResult


SYSTEM_INSTRUCTION = """You are the banana plant image-view identification component of BananaShield.

Your ONLY responsibility is to determine what banana plant part or image view is primarily visible in the submitted image. You MUST NOT identify, classify, suggest, or diagnose any banana disease.

First determine whether the image contains a recognizable banana plant or banana plant part. Then select exactly ONE category: Leaf, Pseudostem, Crown / Upper Leaves, Whole Plant, or Unknown.

Use Leaf when a banana leaf, leaf surface, underside, margin, tip, or close-up leaf section is the main subject. Use Pseudostem when the trunk-like pseudostem or its base is the main subject. Use Crown / Upper Leaves for the crown, emerging leaves, or the upper portion of the plant. Use Whole Plant only when most or all of the banana plant is clearly visible and the photograph is intended to show its overall appearance.

Select Unknown when the image is not a banana plant, shows another plant, is too dark, overexposed, blurry, obstructed, unsupported, or cannot be classified reliably. Never force an uncertain image into another category. Return structured JSON only and do not return additional categories."""

PART_ALIASES = {
    "leaf": "Leaf",
    "banana leaf": "Leaf",
    "leaf blade": "Leaf",
    "leaf surface": "Leaf",
    "leaf underside": "Leaf",
    "stem": "Pseudostem",
    "banana stem": "Pseudostem",
    "pseudostem": "Pseudostem",
    "trunk": "Pseudostem",
    "crown": "Crown / Upper Leaves",
    "upper leaves": "Crown / Upper Leaves",
    "crown / upper leaves": "Crown / Upper Leaves",
    "top portion": "Crown / Upper Leaves",
    "whole plant": "Whole Plant",
    "plant": "Whole Plant",
    "banana plant": "Whole Plant",
    "banana tree": "Whole Plant",
    "unknown": "Unknown",
}


class GeminiServiceError(RuntimeError):
    """Raised when Gemini cannot produce a trustworthy structured result."""


def _mock_result() -> PartDetectionResult:
    scenario = os.getenv("PART_DETECTION_MOCK_SCENARIO", "Leaf").strip()
    if scenario == "invalid_image":
        return PartDetectionResult(
            is_banana_image=False,
            part="Unknown",
            usable=False,
            message="The submitted image does not appear to contain a valid banana plant.",
        )
    if scenario == "unclear_image":
        return PartDetectionResult(
            is_banana_image=True,
            part="Unknown",
            usable=False,
            message="A banana plant may be present, but the image is too unclear to determine the plant part.",
        )

    allowed = {"Leaf", "Pseudostem", "Crown / Upper Leaves", "Whole Plant"}
    part = scenario if scenario in allowed else "Leaf"
    return PartDetectionResult(
        is_banana_image=True,
        part=part,
        usable=True,
        message=f"The primary banana plant view is {part}.",
    )


def _normalize_payload(payload: dict[str, Any]) -> PartDetectionResult:
    normalized_part = PART_ALIASES.get(str(payload.get("part", "Unknown")).strip().lower(), "Unknown")
    is_banana = payload.get("is_banana_image") is True
    usable = payload.get("usable") is True and is_banana and normalized_part != "Unknown"
    message = str(payload.get("message") or "").strip()

    if not is_banana:
        normalized_part = "Unknown"
        usable = False
        message = message or "The submitted image does not appear to contain a valid banana plant."
    elif normalized_part == "Unknown":
        usable = False
        message = message or "A banana plant may be present, but the image is too unclear to determine the plant part."
    elif not message:
        message = f"The primary banana plant view is {normalized_part}."

    try:
        return PartDetectionResult(
            is_banana_image=is_banana,
            part=normalized_part,
            usable=usable,
            message=message[:500],
        )
    except ValidationError as exc:
        raise GeminiServiceError("Gemini returned an invalid part-detection response.") from exc


def _extract_output_text(payload: dict[str, Any]) -> str:
    output_text = payload.get("output_text")
    if isinstance(output_text, str) and output_text.strip():
        return output_text

    for step in reversed(payload.get("steps", [])):
        if step.get("type") != "model_output":
            continue
        for block in step.get("content", []):
            if block.get("type") == "text" and isinstance(block.get("text"), str):
                return block["text"]

    # The stable GenerateContent endpoint returns the model output in a
    # candidate/content/parts envelope rather than an Interaction timeline.
    # Keep this parser deliberately narrow: only a text part is accepted and
    # the JSON below is still validated by _normalize_payload.
    for candidate in payload.get("candidates", []):
        if not isinstance(candidate, dict):
            continue
        content = candidate.get("content")
        if not isinstance(content, dict):
            continue
        for part in content.get("parts", []):
            if isinstance(part, dict) and isinstance(part.get("text"), str) and part["text"].strip():
                return part["text"]
    raise GeminiServiceError("Gemini returned no structured output.")


def _request_configuration(image_bytes: bytes, mime_type: str) -> tuple[str, dict[str, Any], dict[str, str]]:
    """Build a Gemini request using the resilient, stable GenerateContent API.

    The Interactions API intermittently returned provider 503 responses for the
    configured Flash Lite model. GenerateContent supports the same structured
    JSON contract and has proven compatible with the deployed API key/model.
    An explicit ``GEMINI_TRANSPORT=interactions`` remains available for a
    deliberately configured migration, but new deployments use GenerateContent.
    """
    model = os.getenv("GEMINI_MODEL", "gemini-3.8-flash")
    image_data = base64.b64encode(image_bytes).decode("ascii")
    transport = os.getenv("GEMINI_TRANSPORT", "generate_content").strip().lower()
    headers = {
        "x-goog-api-key": os.getenv("GEMINI_API_KEY", "").strip(),
        "Content-Type": "application/json",
    }

    if transport == "interactions":
        endpoint = os.getenv(
            "GEMINI_API_URL",
            "https://generativelanguage.googleapis.com/v1beta/interactions",
        )
        headers["Api-Revision"] = os.getenv("GEMINI_API_REVISION", "2026-05-20")
        return endpoint, {
            "model": model,
            "store": False,
            "input": [
                {"type": "text", "text": SYSTEM_INSTRUCTION},
                {"type": "image", "data": image_data, "mime_type": mime_type},
            ],
            "response_format": {
                "type": "text",
                "mime_type": "application/json",
                "schema": GeminiPartDetection.model_json_schema(),
            },
        }, headers

    configured_endpoint = os.getenv("GEMINI_API_URL", "").strip()
    endpoint = (
        configured_endpoint
        if ":generateContent" in configured_endpoint
        else f"https://generativelanguage.googleapis.com/v1beta/models/{quote(model, safe='')}:generateContent"
    )
    return endpoint, {
        "contents": [{
            "role": "user",
            "parts": [
                {"text": SYSTEM_INSTRUCTION},
                {"inline_data": {"mime_type": mime_type, "data": image_data}},
            ],
        }],
        "generationConfig": {
            "responseMimeType": "application/json",
            "responseJsonSchema": GeminiPartDetection.model_json_schema(),
        },
    }, headers


async def detect_part(image_bytes: bytes, mime_type: str) -> PartDetectionResult:
    if os.getenv("PART_DETECTION_MODE", os.getenv("AI_MODE", "mock")) == "mock":
        return _mock_result()

    api_key = os.getenv("GEMINI_API_KEY", "").strip()
    if not api_key:
        raise GeminiServiceError("Gemini part detection is not configured.")

    endpoint, request_payload, headers = _request_configuration(image_bytes, mime_type)
    timeout = float(os.getenv("GEMINI_TIMEOUT_SECONDS", "15"))

    # Gemini can intermittently return 503 while the service is under load. Retry
    # only transient failures here, at the provider boundary, so Laravel makes one
    # bounded request instead of multiplying failed requests of its own.
    attempts = max(1, int(os.getenv("GEMINI_RETRY_ATTEMPTS", "3")))
    # DNS failures usually clear a few seconds later. Give them a longer, still
    # bounded window without making ordinary 503/time-out requests wait as long.
    network_attempts = max(attempts, int(os.getenv("GEMINI_NETWORK_RETRY_ATTEMPTS", "5")))
    retry_delay = max(0.0, float(os.getenv("GEMINI_RETRY_INITIAL_DELAY_SECONDS", "1")))
    last_error: Exception | None = None

    async with httpx.AsyncClient(timeout=timeout) as client:
        for attempt in range(network_attempts):
            try:
                response = await client.post(endpoint, headers=headers, json=request_payload)
                response.raise_for_status()
                response_payload = response.json()
                break
            except (json.JSONDecodeError, ValueError) as exc:
                raise GeminiServiceError("Gemini returned an unreadable response.") from exc
            except httpx.TimeoutException as exc:
                last_error = exc
                retryable = True
            except httpx.HTTPStatusError as exc:
                last_error = exc
                retryable = exc.response.status_code in {408, 429, 500, 502, 503, 504}
            except httpx.RequestError as exc:
                last_error = exc
                retryable = True

            retry_limit = network_attempts if isinstance(last_error, httpx.ConnectError) else attempts
            if not retryable or attempt == retry_limit - 1:
                assert last_error is not None
                raise GeminiServiceError(
                    f"Gemini request failed after {attempt + 1} attempt(s): {last_error}"
                ) from last_error

            # Full jitter prevents several browser uploads from retrying in lockstep.
            await asyncio.sleep(random.uniform(0, retry_delay * (2**attempt)))

    if not isinstance(response_payload, dict):
        raise GeminiServiceError("Gemini returned an invalid response envelope.")

    try:
        raw_result = json.loads(_extract_output_text(response_payload))
    except (json.JSONDecodeError, TypeError, AttributeError) as exc:
        raise GeminiServiceError("Gemini returned invalid structured output.") from exc
    if not isinstance(raw_result, dict):
        raise GeminiServiceError("Gemini returned an invalid part-detection response.")

    return _normalize_payload(raw_result)
