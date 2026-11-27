# Customer messages

On Customers, choose **Actions → Send message**, select SMS or email, enter the message, then send. Only channels with valid saved customer contact details appear. If neither is available, the page links to editing the customer's details.

Owners and users with `manage_customers` or `edit_customers` may compose and send. The server checks business ownership and staff branch assignments. Recipients always come from the customer record; submitted phone numbers or email addresses cannot override them.

SMS uses the existing `services.mshastra` configuration. Email uses Laravel's configured mail transport and sender; replies go to the business email when valid. Production requires working SMS credentials/credits and a delivering mail transport. Log/array mail transports do not deliver external email.

Messages have a 1,600-character limit. A single-use form token prevents duplicate submissions, and sending is limited to ten requests per minute per authenticated user. Success means accepted for sending, rather than confirmed delivery. Failures preserve the message and consume the submission token to avoid retrying an uncertain delivery automatically. Open the form again to make a deliberate new attempt.

Routes: `GET /tenant/customers/{customer}/message` and `POST /tenant/customers/{customer}/message`. No database migration is required.

Verification: `vendor/bin/phpunit tests/Feature/CustomerMessageTest.php --do-not-cache-result`. Tests fake SMS and email delivery; no real messages are sent.
