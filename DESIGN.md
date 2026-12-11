---
name: BananaShield
description: A restrained field-operations interface for preliminary banana-plant screening and traceable farm records.
colors:
  forest-deep: "#14372a"
  leaf-action: "#1d6644"
  field-gold: "#e5b74d"
  field-paper: "#fffefa"
  surface-soft: "#f3f6ef"
  ink: "#102a20"
  text-muted: "#587064"
  border-subtle: "#d8e0d5"
  success: "#1d6a42"
  warning: "#986415"
  error: "#a33d34"
typography:
  display:
    fontFamily: "Aptos Display, Aptos, Segoe UI Variable, Segoe UI, sans-serif"
    fontSize: "clamp(31px, 3.5vw, 48px)"
    fontWeight: 750
    lineHeight: 1.06
    letterSpacing: "-0.035em"
  body:
    fontFamily: "Aptos, Segoe UI Variable, Segoe UI, ui-sans-serif, system-ui, sans-serif"
    fontSize: "16px"
    lineHeight: 1.65
  label:
    fontFamily: "Aptos, Segoe UI Variable, Segoe UI, ui-sans-serif, system-ui, sans-serif"
    fontSize: "13px"
    fontWeight: 700
rounded:
  control: "10px"
  panel: "14px"
spacing:
  compact: "12px"
  standard: "16px"
  panel: "24px"
  section: "40px"
components:
  button-primary:
    backgroundColor: "{colors.leaf-action}"
    textColor: "#ffffff"
    rounded: "{rounded.control}"
    padding: "10px 17px"
    height: "44px"
  button-secondary:
    backgroundColor: "{colors.field-paper}"
    textColor: "#234b37"
    rounded: "{rounded.control}"
    padding: "10px 17px"
    height: "44px"
  input-default:
    backgroundColor: "{colors.field-paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "12px 14px"
    height: "48px"
  card-default:
    backgroundColor: "#ffffff"
    textColor: "{colors.ink}"
    rounded: "{rounded.panel}"
    padding: "24px"
---

# Design System: BananaShield

## Overview

**Creative North Star: "The Field Operations Ledger"**

BananaShield should feel like dependable farm equipment translated into a calm digital workspace: durable, immediately legible in bright field conditions, and precise enough for office review. The interface prioritizes the case record and the next accountable action over decorative dashboard treatment.

The system uses an agricultural palette with a restrained visual hierarchy. The existing banana-and-shield emblem remains the focal brand asset; leaf green is reserved for active work, yellow is navigation and attention, and warm paper surfaces keep dense records approachable.

**Key Characteristics:**

- Evidence-first page hierarchy with one clear primary action.
- Calm, high-contrast operational surfaces for field and office use.
- Role-aware navigation that stays consistent across workspaces.
- Visible uncertainty and semantic status treatment; color never carries meaning alone.

## Colors

Deep green anchors navigation and trusted primary action, while field paper and softened green-gray surfaces support long sessions with records and forms.

### Primary

- **Canopy Green:** the primary active-work color for navigation, primary buttons, and positive completion states.
- **Field Gold:** a limited wayfinding and attention color, never a general decorative accent.

### Neutral

- **Field Paper:** the readable application surface behind forms and records.
- **Soft Canopy:** the page ground and quiet secondary surface.
- **Ledger Ink:** headings, important numbers, and high-emphasis controls.
- **Leaf Shadow:** secondary copy, help text, and subdued navigation.
- **Crop Line:** the structural divider for panels, tables, and form fields.

### Named Rules

**The Evidence-First Rule.** Green identifies the route to action; yellow signals a decision point; neither replaces a written status, icon, or recovery instruction.

## Typography

**Display Font:** Aptos Display with Aptos and Segoe UI Variable fallbacks.

**Body Font:** Aptos with Segoe UI Variable, Segoe UI, and system sans fallbacks.

**Character:** A humanist system sans keeps field instructions, structured data, and long notes clear without introducing fragile web-font dependencies. Display and body share one voice, with weight and scale providing the hierarchy.

### Hierarchy

- **Display:** 750 weight, responsive 31–48px scale, 1.06 line-height; page titles and pivotal result names.
- **Headline:** 700–750 weight, 23–28px; section and feature-card titles.
- **Title:** 700 weight, 17–19px; cards, records, and form groups.
- **Body:** 16px at 1.65 line-height; explanatory content stays within a 65ch measure.
- **Label:** 700 weight, 13px; field labels and concise contextual metadata.

### Named Rules

**The Plain-Language Rule.** Controls name the user action and supporting text names the operational consequence; no generic action labels or unsupported clinical certainty.

## Layout

Desktop workspaces use a stable 252px navigation rail with a content column up to 1280px. The app shell has generous page padding, while record and form modules use a 16–24px internal rhythm. Titles sit directly above their operational context; the old decorative kicker pattern is not used.

At 900px, the rail gives way to a single-column workspace. At 640px, the header compresses, mobile navigation becomes the persistent route map, actions expand to usable full-width targets, and table containers preserve readable horizontal access instead of compressing important data into illegible columns.

## Elevation & Depth

Depth is tonal and structural, not ornamental. Default cards use a subtle border and near-flat ambient lift; only interactive records gain a soft, offset shadow on hover. The dashboard welcome panel is a tonal field rather than a floating glass card.

### Shadow Vocabulary

- **Resting surface:** `0 1px 2px rgba(16,42,32,.035)` for stable records and panels.
- **Interactive lift:** `0 12px 28px rgba(16,42,32,.07)` for report rows on hover only.
- **Primary action:** `0 5px 12px rgba(23,91,58,.16)` for action affordance, increasing slightly on hover.

### Named Rules

**The Quiet-At-Rest Rule.** A surface should earn elevation through interaction or hierarchy; shadow is never decoration.

## Shapes

Controls use compact 10px curves for precision; panels use 14px curves for a calm, durable container language. Borders are low-contrast crop lines, not thick color strips. Pills are reserved for compact status and filter indicators, never used as a replacement for page structure.

## Components

### Buttons

Primary buttons are Canopy Green with white text, 44px minimum height, and concise verb-led labels. Secondary buttons are field-paper surfaces with a stronger green outline. Hover uses a short upward lift and color shift; focus stays visibly outlined.

### Cards / Containers

Cards are white record surfaces with a quiet crop-line border, 14px corner radius, and 20–28px padding. Avoid nesting cards: use headings, dividers, and spacing to organize content already inside a panel.

### Inputs / Fields

Inputs are warm-white, 48px minimum height, and carry a visible green focus border plus a soft 3px focus halo. Field labels remain above the input and help text explains format, consequence, or recovery.

### Navigation

The dark Canopy Green header carries the persistent brand. The desktop rail uses a quiet default link and solid active state; mobile reduces the route map to labeled, touch-sized controls at the bottom of the viewport. The currently selected route is always explicit.

### Status

Status labels pair compact semantic color with uppercase-weighted text and surrounding context. Warnings, errors, and success must be understandable from their written label without relying on color.

## Do's and Don'ts

### Do:

- **Do** give each page one obvious action that matches the user's current role.
- **Do** preserve private-image, preliminary-screening, and uncertainty language wherever a record or result is shown.
- **Do** use the established 10px control and 14px panel radii.
- **Do** keep primary interaction targets at least 44px tall and preserve visible keyboard focus.
- **Do** adapt dense record pages into a deliberate mobile sequence rather than simply shrinking desktop columns.

### Don't:

- **Don't** replace operational data with fabricated KPI values or epidemiological claims.
- **Don't** introduce decorative gradients, glass panels, glow effects, or icon-only actions without an accessible name.
- **Don't** use stacked cards as generic layout scaffolding.
- **Don't** use color alone to communicate screening result, case status, or validation state.
