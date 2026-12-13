# Desktop/Web portfolio

This folder is served by PHP through \`index.php\`. The \`page\` query parameter is restricted to the built-in home, about, projects, and contact pages. Existing HTML entry files redirect to those routes.

## Run locally

From the repository root, start PHP's built-in development server:

\`\`\`sh
php -S 127.0.0.1:8000 -t Desktop/Web
\`\`\`

Then open \`http://127.0.0.1:8000/\`.

## Contact form

The form validates the submitted name, email, and message on the server, uses a session CSRF token and a hidden honeypot, and redirects after successful submission. It does not write messages to a database or file.

For delivery, configure the hosting environment with:

- \`PORTFOLIO_CONTACT_TO\`: the inbox that should receive messages.
- \`PORTFOLIO_CONTACT_FROM\`: a sender address configured for the hosting domain.

The server must also have PHP's \`mail()\` function and an outgoing mail service configured. If these are missing, the page shows the direct email link instead. Keep mail settings in the hosting environment, not in source control.

## Styling

All page styling is in \`styles.css\`. The theme toggle is the only separate browser script and saves the preference when local storage is available. The empty \`Home.html\` file is intentionally left untouched.
