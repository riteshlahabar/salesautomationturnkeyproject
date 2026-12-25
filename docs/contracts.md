# How the modules connect

Modules talk only through these. Do not change one without updating this file.

| Owner | Contract | Used by |
|---|---|---|
| Leads | `businesses` table, `Business` model | Research, Pricing, Proposal |
| Leads | event `BusinessAdded` (after commit) | Research |
| Leads | `BusinessRowAction`: a module adds a button to each business row | all |
| Leads | `BusinessUsage`: a module blocks the delete of a business it uses | all |
| Ai | `AiClient::structured()`, monthly limit, usage log | Research, Pricing, Demo, Proposal |
| Research | event `OpportunityQualified` with business id | Pricing |
| Solution | event `SolutionReady` with solution id (can repeat) | Demo |
| Solution | `ClientView::forSolution()`: `ClientSolution`, nothing confidential | Proposal |
| Demo | `DemoSpec`, and `DemoSpecSource` which Solution implements | Solution, Demo |
| Demo | `DemoChecker::check(string $html, ?DemoSpec $spec): DemoReport` | Demo |
| Demo | `PublishableDemos::latestFor(int $solutionId)` | Proposal |
| Demo | `RequestDemo::handle(demoId, newRound)`: a person starts or continues a demo | screens |
| Dashboard | listens to `MeetingBooked` and `HighInterestReached`; reads only | - |
| Solution | `RequestSolution::handle(user, solutionId)`: design again; `PriceRights::allows(user)`: may see cost | screens |
| IntentScore app | `/api/v1` with its own token; prices in whole rupees | IntentScore module |
| IntentScore | `ProposalSource` (Proposal implements it), job `SendProposal(id, version)` | Proposal |
| IntentScore | `SentProposal`: link, numbers, events | Proposal, Dashboard |
| IntentScore | events `MeetingBooked`, `HighInterestReached` (inside a transaction) | Dashboard |

- A module adds its own migrations; it never edits another module's table.
- Tests use `FakeAiClient`; they never call the paid API.
- Never call the AI inside a database transaction.
- Access rights use the menu list in the Access module.
