# MVC Budget UI
This document records a refinement of the existing navy-and-blue application. It does not introduce a replacement brand or change business rules.

## Use scene
Staff manage budgets and approvals in a task-oriented interface. Financial data, current fiscal year and the next permitted action lead. Desktop and tablet support dense tables; mobile keeps the same actions with local table scrolling.

## Foundations
- Default family: Sarabun; existing Prompt and Kanit preferences remain supported and load only when selected.
- Body/control text: 16px. Secondary text: 14px. Table text: 15px, with tabular numerals.
- Navy identity: #1e293b. Canvas: #f5f7fa. Main text: #1e293b. Muted text: #526176.
- The configured primary color remains the brand accent. Action colors use a darker mix to keep text readable.
- Light and dark themes map surface, text, border, semantic and focus tokens separately.
- Panel radius: 12px; control radius: 8px. Panels use borders. Shadows are reserved for overlays.
- Space: 4/8/12/16/20/24/28/32px. Dense related controls stay together; page sections have more separation.

## Shared rules
- Fiscal-year controls remain visible at mobile widths. Distinguish global active-year changes from personal historical viewing.
- Every POST form keeps its existing action, field names and CSRF token inside the form.
- Table headers use column scope. Overflow regions can receive keyboard focus and announce horizontal scrolling.
- Icon-only actions have accessible names. Menus use real buttons, and settings tabs support arrow keys.
- Money is right-aligned with tabular numerals. Existing calculated values remain unchanged.
- Dark mode never makes elevated surfaces transparent.
- Motion is short and conveys state; reduced-motion users retain immediate feedback.
- Financial summaries use neutral surfaces; semantic color belongs to state and action.
- No database schema, controllers, actions, authentication policy or fiscal-year rules are part of this refinement.

## Verification
Use `node tests/ui-review.cjs` for read-only rendering checks. With `--serve`, the same tool exposes temporary snapshots for browser diagnostics. It rejects all POST requests and uses existing test accounts in MySQL read-only transactions.

## Independent budget workspaces (2026-10-25)
Operate surfaces now separate estimated and actual categories, projects, amounts and central funds. Grouped tables follow the supplied reference: slate category heading, blue leading edge (explicit user reference), navy table headers, numeric alignment and per-category totals. Shared actual reports use allocation as the denominator; reserved spend is labeled explicitly. See docs/BUDGET-SCOPES.md for migration and checks.

## Project operations (2026-10-25)
Operate mode: separate financial figures from procurement stages and manual project execution progress. The read-only director home exposes current owner, deadlines and update time. Use inline disclosure forms, preserve keyboard controls, scroll only tables on small screens, and use #93c5fd links on dark tables. Source-specific money stays separate; every write is role-gated and version-checked.
