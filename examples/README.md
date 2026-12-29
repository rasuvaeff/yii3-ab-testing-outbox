# Examples

Every script runs on its own: no server, no database, no configuration.

| Script | Shows | Needs a server? |
|---|---|---|
| `basic-usage.php` | Which messages the outbox gets for an exposure, an order reported twice and a refund | No |

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 php examples/basic-usage.php
```
