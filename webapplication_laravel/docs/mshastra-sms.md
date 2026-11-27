# Mshastra SMS

Order confirmations, branch order alerts, and pending/completed order status messages
use `App\Services\MshastraSmsService`.

Super Admin can also open **Send SMS** in the sidebar (`/superadmin/sms`), search
for a registered user, select a recipient, and compose a message. The send action
uses the selected user's saved phone number. Users without a valid number cannot
be selected. Only authenticated Super Admin accounts can access this page or send
messages; submissions are limited to ten per minute per administrator.
Each business row also has an **SMS** shortcut. It opens this form filtered to
that business, with its owner preselected when present. Super Admin may instead
select another user of the same business. Search and successful submissions keep
the business context, and the send action checks the selected user's membership
before submitting to their saved phone number.
The form includes personalized Kiswahili introduction and welcome templates with
the support numbers `0622080947 / 0746118221`. Selecting a template prepares the text for review;
it does not send a message until the administrator presses Send SMS.

New active business owners and customer accounts receive a personalized welcome
SMS when their saved phone number is valid. The `UserSmsObserver` schedules this
only after the registration transaction commits. `SendWelcomeSms` runs after the
HTTP response, so SMS errors do not block registration and no queue worker is
required. Account edits and rolled-back registrations do not schedule a welcome.
Existing users are not messaged automatically by deployment. Set
`MSHASTRA_WELCOME_SMS_ENABLED=false` to disable automatic welcomes.

On **Customer Prospects** (`/superadmin/customer-prospects`), Super Admin can
select individual prospects, use the table header checkbox for the current page,
or press **Chagua wote** to select every record matching the current filters
across all pages. The editable introduction message is submitted only when the
administrator presses **Tuma SMS kwa waliochaguliwa**. Recipient numbers come from
saved `owner_phone` fields; invalid numbers and duplicates are skipped. A single
JSON request submits the selected unique numbers. The result reports gateway
acceptance counts and warns when some results remain unconfirmed. A one-time
form token prevents duplicate browser submissions for 24 hours. No automatic
retry occurs. This action is restricted to Super Admin and five requests per minute.

Configure these values in the Laravel application's `.env` on each server:

```dotenv
MSHASTRA_API_URL=https://mshastra.com/sendsms_api_json.aspx
MSHASTRA_PROFILE_ID=your-profile-id
MSHASTRA_PASSWORD=your-password
MSHASTRA_SENDER_ID=STOCKFLOW
```

The local `.env` uses the endpoint and credentials supplied for this project.
Use HTTPS when supported by your account endpoint. Keep credentials out of source control.
After changing server configuration, run `php artisan config:clear` (or rebuild
the deployment's configuration cache with `php artisan config:cache`). Restart
long-running queue workers if they send SMS.

Mshastra must allow the public outbound IP of each server that submits SMS.
An `IP address not allowed` response means you must add that IP to your account's
allowed IP list or ask Mshastra support to allow it. Local development uses your
internet connection's public outbound IP; production may use a different IP.
Recognized gateway rejections are shown on the Super Admin form and recorded as
safe explanations in the Laravel log. Raw gateway responses are never exposed.

The integration posts a JSON array using the `user`, `pwd`, `number`, `msg`,
`sender`, and `language` fields from the provider's
[API specification, page 19](https://www.smshare.fr/assets/bs3/img/blog/opencart/doc/mobishastra/Mobishastra_API_Document.pdf).
Unicode messages use UTF-16BE hexadecimal text. Local Tanzanian numbers are
prefixed with `255`; international numbers retain their country codes.

The service accepts the documented `response: "send success"` format and the live
endpoint's `str_response: "message_id,number,Send Successful"` format. In the live
format, the message ID and recipient must match the JSON receipt and request.
This confirms gateway acceptance; it does not
confirm delivery to a handset. Failures return `false` and log a sanitized gateway
status without credentials, message text, or phone numbers. Submissions are not
automatically retried because that could send duplicate messages.

Run the isolated mocked tests without sending SMS:

```sh
php artisan test --filter=MshastraSmsServiceTest
```
