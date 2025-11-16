# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {JWT_TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

All protected endpoints require a valid JWT Bearer token obtained from the login endpoint. Include the token in the <code>Authorization</code> header as: <code>Authorization: Bearer {YOUR_JWT_TOKEN}</code>
