# DDD modules

Business code is grouped by bounded context under `app/Modules`.

Use this structure for each module:

```text
app/Modules/<ModuleName>/
├── Domain/          # Entities, value objects, domain services and contracts
├── Application/     # Use cases, commands, queries and DTOs
├── Infrastructure/  # Eloquent, Redis and external service adapters
└── Presentation/    # HTTP controllers, requests and API resources
```

Keep the domain layer independent from Laravel and infrastructure. Dependencies
point inward: Presentation and Infrastructure may depend on Application and
Domain, while Domain depends on neither.
