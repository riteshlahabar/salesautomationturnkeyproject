# How the modules connect

Modules talk only through these.

| Owner | Contract | Used by |
|---|---|---|
| Leads | `businesses` table, `Business` model | Research, Pricing, Proposal |
| Leads | event `BusinessAdded` (after commit) | Research |
| Leads | `BusinessRowAction`: a module adds a button to each business row | all |
| Leads | `ReportBusinessStep::handle(businessId, BusinessStatus)`: a step is reached, never back | all |
| Leads | `BusinessUsage`: a module blocks the delete of a business it uses | all |
| Audit | `AuditRecorder::madeByAi()`, `KeepsHistory`, `TechnicalRecords` | all |
| Ai | `AiClient::structured()`, monthly limit, usage log | Research, Pricing, Demo, Proposal |
| Research | event `OpportunityQualified` with business id | Pricing |
| Solution | event `SolutionReady` with solution id (can repeat) | Demo |
| Solution | `ClientView::forSolution()`: `ClientSolution`, nothing confidential | Proposal |
| Demo | `DemoSpec`, and `DemoSpecSource` which Solution implements | Solution, Demo |
| Demo | `DemoChecker::check(string $html, ?DemoSpec $spec): DemoReport` | Demo |
| Demo | `PublishableDemos::latestFor(int $solutionId)` | Proposal |
| Demo | event `DemoReady` with solution id (can repeat) | Proposal |
| IntentScore | `RequestSending::handle(proposalId, version)` | Proposal |
| Proposal | `ProposalStates::newest($proposal)`: the status people see | all |
| IntentScore app | `/api/v1` with its own token; prices in whole rupees | IntentScore module |
| IntentScore | `ProposalSource`: Proposal gives only approved, newest, up-to-date versions | Proposal |
| Proposal | `Proposal::result`: changed only by `RecordResult` | Dashboard |
| IntentScore | `SentProposal`: link, numbers, events | Proposal, Dashboard |
| IntentScore | events `MeetingBooked`, `HighInterestReached` (inside a transaction) | Dashboard |

- A module adds its own migrations; it never edits another module's table.
- Tests use `FakeAiClient`; they never call the paid API.
- No AI call inside a transaction.
- Access rights use the menu list in the Access module.
