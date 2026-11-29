# Changelog - SAT Ica Web

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial project structure and security architecture
- ODD specification document (`odd/tasks/sat-ica-web.md`)
- Security hardening documentation (`SECURITY.md`)
- Deployment guide for cPanel (`DEPLOY.md`)
- Incident response runbook (`INCIDENT_RESPONSE.md`)
- GitHub Actions CI/CD workflow
- Docker Compose for local development

### Security
- CSP Level 3 with nonces implementation plan
- Rate limiting strategy (login: 5/min, admin: 30/min, API: 60/min)
- 2FA mandatory for all privileged roles
- RBAC with Spatie Laravel Permission
- Audit trail with Owen-it Auditing
- HTML Purifier for XSS prevention
- Secure file upload (WebP conversion, magic bytes validation, metadata stripping)

---

## [1.0.0] - 2024-XX-XX

### Added
- Laravel 11 project initialization
- Filament v3 admin panel
- Authentication with Laravel Breeze + 2FA
- Articles/News module (CRUD, categories, tags, scheduling)
- Advertising module (banners, zones, impression tracking)
- Organizational chart module (hierarchical, drag-drop admin)
- About/Transparency module (static pages, legal compliance)
- Public frontend with HTMX + Alpine.js
- TailwindCSS design system
- Pest test suite structure
- Security headers middleware
- Backup configuration (spatie/laravel-backup)

### Security
- All security measures from SECURITY.md implemented
- CSP nonce middleware active
- Rate limiting on all routes
- FormRequest validation with SafeInput rule
- Audit trail on all critical models
- Secure file upload service

---

## Versioning Policy

- **MAJOR**: Breaking changes, major architecture shifts, security model changes
- **MINOR**: New features, modules, backward-compatible improvements
- **PATCH**: Bug fixes, security patches, documentation updates

## Release Process

1. Update version in `composer.json` and `package.json`
2. Update CHANGELOG.md with release date
3. Create git tag: `git tag -a v1.0.0 -m "Release v1.0.0"`
4. Push tag: `git push origin v1.0.0`
5. GitHub Actions creates release automatically
6. Deploy to staging → validate → deploy to production

## Security Releases

Security patches are released as PATCH versions immediately.
Critical vulnerabilities may trigger MAJOR version if breaking changes required.

---

**Maintainer**: Equipo Desarrollo SAT Ica
**Security Contact**: seguridad@sat-ica.gob.pe