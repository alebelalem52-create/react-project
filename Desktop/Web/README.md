# Desktop/Web portfolio

Each page has its own PHP file:

- \`home.php\`
- \`about.php\`
- \`projects.php\`
- \`contact.php\`

The shared setup, navigation, and footer are in \`includes/\`. \`index.php\` routes the home page and keeps support for \`?page=home|about|projects|contact\`.

## Run locally

From the repository root, start PHP's built-in development server:

\`\`\`sh
php -S 127.0.0.1:8000 -t Desktop/Web
\`\`\`

Then open \`http://127.0.0.1:8000/\`.

## Contact form

The form validates submitted values, uses a session CSRF token, a honeypot, and a short rate limit. It sends through PHP's \`mail()\` function and does not save messages to a database or file.

Configure the hosting environment with:

- \`PORTFOLIO_CONTACT_TO\`: the inbox that receives messages.
- \`PORTFOLIO_CONTACT_FROM\`: a sender address configured for the hosting domain.

The server also needs an outgoing mail service. Keep mail settings in the hosting environment, not in source control.

## Styling and theme

All page styles are in \`styles.css\`. \`theme.js\` applies the device dark preference on first visit, saves the visitor's selection, and handles the email copy button. The empty \`Home.html\` file is intentionally untouched.
