# Qoliber Agent Readiness

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE.md) [![Packagist](https://img.shields.io/packagist/v/qoliber/agent-readiness.svg)](https://packagist.org/packages/qoliber/agent-readiness)

`qoliber/agent-readiness` publishes public storefront discovery for AI agents on Magento: Search for Agents, the API catalog, Agentic Resource Discovery (ARD), robots.txt rules and browser WebMCP. Settings are under **Stores → Configuration → General → Agent Readiness** and default to disabled.

Requires PHP 8.3 or later. It is part of the `qoliber/ai-readiness-suite` metapackage.

```sh
composer require qoliber/agent-readiness
bin/magento module:enable Qoliber_AgentReadiness
bin/magento setup:upgrade
```

## Contributing

Issues and pull requests are welcome at [github.com/qoliber/agent-readiness](https://github.com/qoliber/agent-readiness). See [CONTRIBUTING.md](CONTRIBUTING.md); [AGENTS.md](AGENTS.md) has the same guidance for AI coding agents.

## Security

Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md), never in a public issue.

## License

[MIT](LICENSE.md) © Qoliber. Commercial support and custom work: [qoliber.com](https://qoliber.com).
