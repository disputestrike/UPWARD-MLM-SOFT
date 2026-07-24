# Database data policy

Production exports, customer records, credentials, and payment data must never be
stored in this repository or copied into an application image.

Use versioned, schema-only migrations containing no customer data. Local and CI
fixtures must be synthetic and must use reserved example domains and clearly fake
identities.

The historical production exports that were previously tracked must also be
removed from every Git ref and hosting cache. Removing them from the current
branch alone does not remove them from Git history.
