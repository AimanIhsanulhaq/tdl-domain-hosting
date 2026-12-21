# DOMNEX — Day 6 Part 1: isolated Dynadot sandbox registrar adapter

This patch is additive. It does not alter your completed Safepay flow,
customer cart, live availability search, or existing domain tables.
It adds a sandbox-only registrar adapter, a read-only connectivity command,
and HTTP-faked regression tests. There is intentionally no route, scheduler,
job, or automatic fulfillment action that invokes registration yet.

## 1. Save your known-good Day 5 state

Your latest full regression run had 248 tests passing (777 assertions).
Commit the completed Day 5 work on your own Git branch if not already committed.
Do not include .env or credentials in Git.

Extract this archive separately; merge app, config and tests into the
existing Laravel project. No migration or new Composer dependency is required.

## 2. Obtain a separate Dynadot sandbox API key

In the Dynadot account, open Tools > API (unlock the account as required).
The API settings URL is:

https://www.dynadot.com/account/domain/setting/api.html

Generate the **Sandbox Key**, not the Production Key. The legacy API uses
this key and does not need a REST signature secret. Allow time for the sandbox
account and key to activate. If necessary configure the sandbox API IP
allowlist with your current authorized network's public IP; use the
narrowest appropriate allowlist and do not disable it just to test.

Official documentation:
https://www.dynadot.com/domain/api-document
https://www.dynadot.com/domain/api-commands

The adapter only calls https://api-sandbox.dynadot.com/api3.json.
The existing services.dynadot.api_key remains untouched. Never substitute
the production secret or key into the sandbox setting.

Add the following to .env.example (empty key, both flags false):

```dotenv
DYNADOT_SANDBOX_ENABLED=false
DYNADOT_SANDBOX_API_KEY=
DYNADOT_SANDBOX_WRITES_ENABLED=false
```

Then set these in your local .env (preserve COMMERCE_ENV=sandbox):

```dotenv
DYNADOT_SANDBOX_ENABLED=true
DYNADOT_SANDBOX_API_KEY=YOUR_SANDBOX_KEY
DYNADOT_SANDBOX_WRITES_ENABLED=false
```

Do not paste the actual key in chat or commit it. Leave writes disabled.
Do not change payment automation configuration, production search credentials
or current domain pricing. Restart long-lived workers if needed after a
config change; these new methods are not connected to their queues yet.

## 3. Tests before real API connectivity

Run at the project root, with your existing isolated Pest test database:

```powershell
php artisan config:clear
php artisan test --filter=DynadotSandboxRegistrarTest
php artisan test
php artisan list | Select-String "domnex:check-dynadot-sandbox"
```

Tests use only HTTP fakes and test-only fictional credentials and contact
details. They do not create actual sandbox or live registrar objects.
The test suite deliberately overrides the sandbox-write flag in PHP tests
to exercise contact creation and registration request/response mapping.
On the local application, leave the write flag false.

## 4. Actual sandbox connectivity test (read-only)

```powershell
php artisan domnex:check-dynadot-sandbox saatirwears.com
```

Use the domain from the latest paid sandbox order, or another ordinary test domain. No real purchase is made.
If it is unavailable, that is an acceptable connectivity-test result; availability
will have to be evaluated again when a dedicated sandbox order is fulfilled.

The expected output structure is:

```text
Dynadot sandbox connection verified.
USD sandbox balance: <sandbox amount>
Domain: saatirwears.com
Availability: available
Price data returned: yes
No contacts, orders, registrations or charges were created.
```

A different availability or price-data result may be expected. If the request
fails, do not attempt to create a contact or register a domain to diagnose it.
Check the sandbox key activation, account permissions and IP allowlist first.
The adapter rejects invalid responses and avoids printing provider errors
that might include a credential or PII.

If further debugging is needed, only share the command's safe output.
Do not share raw HTTP requests, full request URLs, headers, full provider
payloads, API keys, REST secrets or real customer contact data. The legacy API
puts credentials and contact parameters in the query string; ensure request
tracing, debug tools and application logs do not record those URLs.

## 5. Request mapping and limits

The public methods of DynadotSandboxRegistrar are:
- balances(): normalized sandbox balances as decimal strings.
- search(domain): fresh availability and the provider's price text.
- createContact(providerReadyContact): records only the returned contact ID.
- register(domain, contactId): one-year sandbox registration acknowledgement.
- domainInfo(domain): normalized registrar status, contact IDs and timestamps.

Only balances/search are exposed via the console command. The two mutating
methods cannot run unless all environment and key checks pass and the separate
write flag is true. No arbitrary API command, URL or currency is accepted.
The adapter supports ordinary lowercase ASCII .com/.net/.org labels,
not IDNs, premium orders, transfers, or multi-year purchases.

A successful register response is only an acknowledgement. The next stage must
persist a unique attempt before any external write and independently read back
domain identity, the saved contact ID, registration/expiration, and status.
A timeout, malformed response, provider error, or mismatched acknowledgement
after a write must be treated as an uncertain outcome. There is no automatic
write retry or compensating delete. A database rollback does not reverse
a provider purchase.

Sandbox response shapes are based on the official API examples. If the
provider returns different types/shapes, the adapter fails closed rather
than inferring success. A new contact ID must be positive; the documented
zero example is not usable as proof of a newly created customer contact.

The adapter does not authorize a purchase based on the search's price text.
The upcoming fulfillment service must parse fresh currency/price and prove
an eligible ordinary domain, enforce the saved cost ceiling, and prevent
underpayment. The legacy register command documentation does not expose an
atomic maximum-price parameter; do not enable live purchasing based on a
preflight price alone. Production registration is impossible with this
sandbox-specific adapter. A live implementation will require its own
authorization, cost controls, contact validation, and provisioning review.
Do not enable writes before the next fulfillment patch.

## 6. Information needed for Day 6 Part 2

I already have the table definitions for domain_contacts and
domain_registrations and the Day 4 checkout's billing snapshot. Please
provide the exact current contents of these existing files (not .env):

```powershell
Get-Content app/Models/DomainRegistration.php
Get-Content app/Enums/DomainRegistrationStatus.php
Get-Content app/Services/Commerce/DomainPricingService.php
```

These will let the fulfillment orchestrator use the actual casts/status
values and pricing rules. The upcoming process should first target a single
explicitly selected paid sandbox order with fictional contact details;
do not bulk fulfill every historical sandbox payment.

## 7. Verification status

The patch was statically reviewed against the existing provided Laravel
project structure and the official Dynadot API descriptions. PHP and the
full application runtime were unavailable in the authoring workspace, so the
new tests and the live sandbox read-only request must be executed on your
Laragon installation before starting the next part.
