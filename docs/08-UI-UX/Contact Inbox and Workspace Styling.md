# Contact inbox and workspace styling

[[FINEX Design System]] · [[Kanban Card Specification]] · [[Record Detail Architecture]]

The main content area opts into workspace.css. Navigation, Accounting, Lending and Collections retain their own presentation. Contacts is a CRM workspace under the lending/clients route. Email addresses and message content preserve their original case.

For contact-linked email, the server resolves the current authorized client address. The composer submits the displayed address for comparison only. A changed reply destination requires explicit confirmation against the displayed address. Refresh stale drafts and review all copies before resending.

Outbound email metadata records recipient_email for new attempts. Historical conversation addresses cannot establish past delivery. SMTP acceptance does not confirm mailbox delivery. IMAP synchronization remains separate.
