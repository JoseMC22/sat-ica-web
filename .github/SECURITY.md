# Security Policy - SAT Ica Web

## Reporting a Vulnerability

**Do NOT open a public GitHub issue for security vulnerabilities.**

Report vulnerabilities privately:

1. **Email**: seguridad@sat-ica.gob.pe (monitored 24/7)
2. **GitHub Security Advisories**: [Report here](https://github.com/JoseMC22/sat-ica-web/security/advisories/new)

### What to include

- Description of the vulnerability
- Steps to reproduce (PoC)
- Affected version/commit
- Impact assessment
- Suggested fix (if any)

### Response timeline

| Severity | Acknowledgment | Fix Release |
|----------|---------------|-------------|
| Critical | 24 hours | 24-48 hours |
| High | 48 hours | 7 days |
| Medium | 7 days | 30 days |
| Low | 14 days | Next sprint |

### Scope

**In scope**:
- The public website and admin panel
- Authentication, authorization, session management
- File upload processing
- API endpoints
- CSP / security headers configuration

**Out of scope**:
- The hosting provider's infrastructure (report to provider)
- Social engineering attacks
- Denial of service attacks
- Automated scanner reports without verified exploitability

### Safe harbor

We will not pursue legal action against good-faith security researchers
who follow this policy and do not exploit vulnerabilities beyond proof of concept.

## Supported versions

| Version | Supported |
|---------|-----------|
| 1.x (main) | ✅ |
| < 1.0 (historical) | ❌ |

## Disclosure policy

Coordinated disclosure: we ask for 90 days before public disclosure,
or immediate disclosure once a fix is released, whichever comes first.
