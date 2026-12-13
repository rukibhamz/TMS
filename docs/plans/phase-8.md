# Phase 8 implementation plan — Finance requests

Status: **done**

Scope: Finance requests with amount (decimal), attachments via evidence morph (`finance_request`), multi-step workflow (HOD → Finance when over threshold) on the shared workflow engine.  
Out of scope: payroll, accounting export, purchase orders.

## Deliverables

1. Role `finance`  
2. `finance_requests` table + model  
3. Workflow definition `finance_request` (HOD step; Finance step when amount ≥ threshold)  
4. API: CRUD-ish submit + act; list queues by role  
5. Web: `/finance` request list/create; act from same screen for HOD/finance  
6. Feature tests + OpenAPI + decisions  
7. Attachments: evidence attachable type `finance_request`; policy + list scoping; UI upload on `/finance`  
8. Permission matrix coverage for finance role  

## Defaults

- Currency `NGN` unless specified  
- Threshold `1000.00` in workflow config (`min_amount` on finance step)  
- Staff/HOD create for own department; Finance/Admin see all pending finance steps  
