# Phase 6 implementation plan — Performance chatbot

Status: **implemented** — tool registry, ChatService (Claude or local router), Ask UI, eval set (35), ChatPhase6Test green.

Scope: Ask chat for HOD / Executive / HR; fixed tool layer with server-side permissions; conversation logging; audit on individual-level queries; evaluation question set.  
Out of scope: writing SQL from the model; recommending discipline/pay; evidence file contents / appraisal comment text in prompts.

Defaults:
- Tools only — no raw SQL.
- **Claude API** when `ANTHROPIC_API_KEY` is set; **local heuristic tool router** otherwise (tests + local without key).
- Answers include figures + dashboard deep links; never HR advice.
- Staff role: **403** on chat endpoints.

---

## Deliverables

1. Tables: `chat_conversations`, `chat_messages`, `chat_tool_calls`  
2. `ChatToolRegistry` implementing PRD tools, each re-checking permissions  
3. `ChatService` — message → tools → answer; log all; audit individual queries  
4. API: `POST /chat`, `GET /chat/conversations`, `GET /chat/conversations/{id}`  
5. Web UI: `/ask`  
6. Evaluation set (≥30 questions) + feature tests (permission isolation)  
7. OpenAPI / README / decisions  

---

## Tools

Per `docs/07-chatbot.md` — wrap MetricsService / KpiService / ReadinessService / Eloquent queries.

---

## Acceptance

- HOD cannot retrieve another department’s KPI via tool args or phrasing  
- Without Anthropic key, heuristic path still answers with tool results  
- Individual-level tool use writes audit log  
- Evaluation fixtures document expected tools for sample questions  
