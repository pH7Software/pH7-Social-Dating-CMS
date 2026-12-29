# Payment integrations

pH7Builder currently treats a successful payment as a one-time membership
purchase with a configured duration. It does not yet own a recurring
subscription lifecycle. In particular, the application has no durable model
for provider customers, subscriptions, invoices, billing periods, scheduled
cancellations, retries, or dunning.

The existing payment providers must therefore remain payment gateways. A
subscription billing platform must not be added to the gateway selector until
the subscription domain described below exists.

## Monthly support for site owners

Open **Admin → Help → Tools and support** to preview designs as a root administrator,
check what help comes with a one-time module purchase or compare optional support from
the maintainer. The [community forum](https://github.com/pH7Software/pH7-Social-Dating-CMS/discussions)
is free. Priority replies and monthly calls are separate benefits. Check your
tier’s price and benefits on [GitHub Sponsors](https://github.com/sponsors/pH-7)
before confirming. To change or cancel, sign in with
the sponsoring account and open **Sponsoring** on the maintainer profile.

For a monthly call, choose one question from the review checklist. For example,
compare memberships expiring this week with confirmed renewals before deciding
whether to send a reminder. Share only the totals you choose to discuss.

GitHub manages the sponsorship. The helper sends no site or member data with
the link. Sponsorship does not change member access, site payment
settings, extension licences or access to the free core.

## Current integration boundary

- PayPal is the only bundled checkout that can currently be exposed after its
  configuration has been validated.
- The legacy Stripe and 2Checkout flows remain unavailable until they are
  migrated to their providers' current APIs and verified end to end.
- The CCBill integration is incomplete and must not be used in production.

New direct gateways should implement the existing one-time payment behaviour
without changing established PayPal checkout or membership fulfilment.

## Review memberships expiring this week

Open **Admin → Billing → Memberships List**. The seven-day expiry count
includes manually assigned plans. The PayPal count shows how many of those
accounts have a completed live checkout for the same member, plan and
membership start time. Each account counts once. If checkout history is
unavailable, the report leaves out the PayPal count.

Choose **Review accounts** beside a plan to see which members make up its
count. The earliest expiry appears first. Times follow the site clock. The
list refreshes when you reopen it, so an account that changes plan or renews
can leave the seven-day window.

For example, if two Gold accounts expire and one has a matching live PayPal
record, check the current term against that payment and any later changes.
A missing match can mean a manual assignment or an older payment record.
Review refunds, cancellations and contact preferences before following up.
The report sends no reminders and changes no access.

## Check the first week after signup

With a paid plan and live PayPal configured, open **Compare first-week PayPal
payments from new members** on the admin dashboard to jump to this report.

In **Admin → Billing → Memberships List**, choose **Last 30 days and first-week
payments**. The first panel groups checkout attempts by currency and start date.
The comparison below it groups members by the week they joined. A member who
makes two payments counts once in the signup comparison.

The two signup groups start 21 and 14 days before today, using the site clock.
Each covers seven dates. The most recent seven days stay out so every account
has had a full week. Both dates appear even when one group is empty. A week
with signups and no qualifying payments has a rate of zero. A week without
signups has no rate.

If the later week is empty, check whether you expected registrations then.
Follow **Check the public signup link** to Launch readiness. Copy the link and
open it in a private browser window. Check for maintenance mode or a closed
registration form before testing checkout. Deleted accounts can also leave
a week empty.

For example, 30 of 50 paid one week and 35 of 70 the next. Five more members
paid, yet the rate fell from 60% to 50%. The later group needed 42 payers
to reach 60%. The report uses the original counts and rounds the required
number up. This comparison cannot tell you why the rate changed or how much
revenue you could recover. Small groups can swing with a single purchase.

Only live PayPal membership checkouts started after joining and confirmed
before the member’s seven-day anniversary qualify. The report reads local
records. Deleted profiles, imports, test profiles and gaps in payment history
can affect the comparison. Check that the same plans were available to each
group before investigating a change. Refunds and fees matter when reviewing
actual revenue.

## Compare two full months of payments

In **Admin → Billing → Memberships List**, choose **Compare two full months**.
The two labels use year and month on the site clock. On 31 March the report
compares January with February, including leap day when present. March is still
in progress. The seven and thirty day views track when checkout started.
This comparison uses the time the site confirmed the live PayPal payment.
A checkout started on 31 January and confirmed on 1 February belongs to February.

For each currency, check the two gross amounts and the number of distinct
paying accounts. A member who pays twice in February counts once. If the
same account also paid in that currency in January, both February payments
are included in the amount from members who paid in both months. That amount
is already part of February’s total. Keep currencies separate.

**First-time payers** counts members whose earliest recorded live PayPal
confirmation falls in that month. Look across all currencies for that first
payment. If someone first pays in USD in January and buys in EUR in February,
they are a first-time payer in January only. If they use both currencies in
January, each January row includes them. Do not sum those rows. Incomplete
history can make a returning buyer appear new.

If fewer members pay for the first time, open the 30-day view. Check whether
fewer people signed up or a smaller share paid within seven days. The signup
cohorts cover different dates, so use them as a lead to investigate.

For example, two members paid EUR 20 each in January. One of those members
made two EUR 20 purchases in February, and another member paid EUR 20 for the
first time. Both months have two payers. One paid in both months and accounted
for EUR 40 of February’s EUR 60 gross.

Review plan lengths and changes before following up. A long plan can skip a
month and an upgrade can generate a second payment. The ledger records gross
payments before refunds, fees and disputes. Missing history can understate
overlap. These figures alone cannot establish renewals, cancellations, payment
recovery or the effect of a particular campaign.

## Subscription platform decision

Recurring billing needs a confirmed operator requirement. Before offering a
subscription checkout, pH7Builder needs to keep membership access in sync
through renewals, failed payments, refunds, plan changes, and cancellations.
The integration also needs to handle delayed or duplicated events and account
for platform fees and operator setup.

## Required subscription foundation

Before adding any subscription billing platform, introduce a provider-neutral
layer that includes:

1. Durable customer, subscription, price/plan, invoice, and entitlement
   records with external provider identifiers.
2. Explicit lifecycle states for trials, activation, renewal, past-due access,
   scheduled cancellation, cancellation, expiration, and refunds.
3. A unique event inbox keyed by provider and event identifier so webhook
   delivery is idempotent, auditable, and retryable.
4. Authenticated webhook endpoints following the provider's current security
   guidance, with strict payload validation and secrets kept out of source
   control and logs.
5. Ordering protection using provider resource versions or event timestamps,
   plus asynchronous processing that acknowledges valid delivery promptly.
6. Recovery and reconciliation jobs for missed, delayed, duplicated, and
   out-of-order events, with safe operator-visible failure states.
7. Transactional entitlement changes so a billing event cannot be recorded
   without applying, or explicitly retrying, its membership effect.
8. Automated contract, lifecycle, replay, failure-recovery, upgrade, and
   backward-compatibility tests.

The provider interface should live alongside, rather than inside, the direct
payment-gateway interface. A billing adapter may create a hosted checkout and
translate provider events, but the application must own canonical subscription
and entitlement state.
