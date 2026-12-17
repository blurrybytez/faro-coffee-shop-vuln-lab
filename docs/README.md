# Faro — Documentation

**Status:** Faro Store is implemented and verified. The functional definition and security contract are kept in this folder. Faro Hub and Faro Reports are not implemented yet. All documentation is written in English.

Faro is a fictional product made up of three web applications with realistic aesthetics and flows. Each application hides an original exploitation chain that is documented outside the interface, in the repository and in the `/labs` section of the blog. The first application built is **Faro Store**; the root README explains how to start it, test it and walk through the chain.

## Documents

| File | Contents |
|---|---|
| [`00-faro-vision.md`](00-faro-vision.md) | Vision, principles, Faro Store scope, roles, data model, site, brand and non-goals |
| [`01-faro-store-user-stories.md`](01-faro-store-user-stories.md) | User stories, business rules, Gherkin acceptance criteria and Faro Store traceability matrix |
| [`02-faro-store-security-contract.md`](02-faro-store-security-contract.md) | Lab boundary: chains, vulnerable/patched versions, security checks and publication rules |
| [`03-verification-results.md`](03-verification-results.md) | Results of the acceptance suite, security checks, exploitation chain and blog build |

## Recommended reading order

1. `00-faro-vision.md` to understand what is going to be built and what is left out.
2. `01-faro-store-user-stories.md` to know exactly how Faro Store must behave.
3. `02-faro-store-security-contract.md` to understand which defects are intentional, how they are verified and how they are fixed.

## Separation rule

- The **Gherkin stories, rules and criteria** describe the correct functional behavior of the product.
- The **security contract** describes the intentional deviations of the vulnerable version, their fix and how to verify them.
- The Faro interface **does not announce** that it is a lab or name vulnerabilities. The repository README, these documents and the `/labs` section do.

## Status of the other applications

Faro Hub and Faro Reports are defined at scope level in `00-faro-vision.md`, but their detailed stories will be written before starting each one. Neither will be implemented until the specification of the previous one is closed.
