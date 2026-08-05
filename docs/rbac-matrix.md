# RBAC Matrix

| Capability | super_admin | manager | branch_receptionist | designer | workshop_receptionist |
|---|---|---|---|---|---|
| Branches / users / roles / settings | full | read (+ machine status) | — | — | machine status |
| Customers | all | all | own branch | — | — |
| Quotations / Orders create | all | all | own branch | — | — |
| Design assign | yes | yes | — | self-claim | — |
| Design upload | yes | yes | — | assigned | — |
| Design approve / revision | yes | yes | own branch orders | submit only | — |
| Production advance | yes | yes | — | — | yes |
| Deliveries | yes | yes | own branch | — | HO dispatch |
| Invoices / payments | yes | yes | own branch | — | — |
| Reports | all | all | own branch | own workload | production |
| Activity logs | all | all | own branch | — | — |

Financial fields are hidden from designer role in API resources.
