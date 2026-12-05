# Modern PHP and mail transport hardening

The development package accepts PHP 8.4, 8.5 and 8.6 after verification on
8.4.28, 8.5.13 and 8.6.0 on Linux. Existing Composer identity, installation
directory and the conflict with `fuel/email` are retained.

## Input and transport changes

Header names must be valid field names. Raw subjects, display names, addresses,
custom headers, attachment metadata and configuration-derived header fields
reject injected control characters. Pass single-line custom header values;
internally generated MIME header folding remains supported. Header validation
still runs with `send(false)` and `validate=false`.

Enabled address validation now covers sender, Reply-To, return-path and
force-to, as well as To/Cc/Bcc. Native `mail()` and sendmail additionally require
a valid envelope mailbox matching `[A-Za-z0-9_.+-]+@[A-Za-z0-9.-]+` and quote it
as one shell argument. Use SMTP for other supported mailbox forms. This closes
the native mailer argument-injection path described by PHP's
[`mail()` documentation](https://www.php.net/manual/en/function.mail.php).

SMTP sends CRLF line endings and applies dot transparency exactly once. Quotes
in display names and attachment filenames are escaped. Single-part encoded
bodies include their Content-Transfer-Encoding header. Native nonzero exit
statuses and incomplete transport writes now cause exceptions. Failed SMTP
connections close immediately without hiding the original exception; destructor
cleanup does not throw a second delivery error. A failed QUIT after the server
has accepted DATA keeps the successful result, avoiding duplicate retries.

Applications passing multiline raw headers, malformed sender/Reply-To addresses
or unusual native envelope local parts need targeted changes before updating.
Use supported setters for structured fields and SMTP for a mailbox outside the
native sender subset.

## Verified scope

The core's `tools/verify-companions.php --group=email` passed 65 checks on each
runtime with enabled warnings and deprecations treated as failures. It uses a
loopback capture-only SMTP server and local PHP capture commands in place of a
real MTA for native `mail()` and sendmail. No real email was sent.

Checks cover text, HTML alternatives, attachments, Unicode subjects, base64,
Bcc envelope/header separation, line-ending/dot handling, injected controls,
native argument boundaries, SMTP recipient refusal and DATA interruption,
complete writes larger than a pipe buffer, early pipe closure even with exit
status zero, and nonzero native exit status.

SMTP command controls are rejected before writing, including EHLO/HELO input.
A local AUTH LOGIN rejection fixture verifies that exception messages, previous
causes and argument traces do not disclose credentials or echoed server text.

Live SMTP authentication and TLS negotiation, remote provider policies, Mailgun,
Mandrill and deployment deliverability remain outside this local acceptance
scope. The core's `docs/companion-acceptance.md` records commands and companion
integration scope. Stable release acceptance remains a separate gate.
