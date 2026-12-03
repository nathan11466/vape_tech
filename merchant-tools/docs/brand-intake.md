# Brand intake: what to ask when a brand comes to you

A brand asking for a coupon page is the best position you will ever be in
with them. They want something, the page does not exist yet, and nothing has
been promised. Everything below is easy to get in that moment and hard to get
afterwards, so the form asks once and asks for all of it.

The order matters. The offer comes first because it is what they came to
give, and a form that opens with twenty policy questions loses people before
they reach it.

## Section 1 — The offer

The reason to do this at all. A code nobody else has is the whole
differentiator: every other site is running the same public code off the same
network feed.

| Ask | Maps to | Why |
| --- | --- | --- |
| Coupon code | `rehub_offer_product_coupon` | — |
| What it gives | `rehub_offer_discount` | `20%`, `$15`, `Free shipping` |
| **Exclusive to us?** | — | The question that decides placement. Ask it outright. |
| If exclusive, for how long | — | An exclusive that leaks next week is worth nothing. Ask for a committed window. |
| Landing URL | `rehub_offer_product_url` | Where the code works. Sometimes a dedicated page, not the homepage. |
| Start date / end date | `rehub_offer_coupon_date` | `Y-m-d H:i`. "No expiry" is an answer. |
| Minimum spend | `disclaimer` | — |
| New customers only? | `disclaimer` | The single most common reason a code "doesn't work". |
| Excluded products or brands | `common_exclusions` | Clearance and bonded stock are usually out. |
| Stacks with other offers? | `stacking_policy` | — |
| One use per customer? | `disclaimer` | — |

Ask for **two or three offers**, not one. A page with a single code looks
thin, and a brand that has a sitewide code usually also has free shipping
over some amount and a clearance section.

### On asking for an exclusive

Say that an exclusive drives materially more traffic and that it suits both
sides. That is enough, and it is better than offering a menu of placements:
a promise of "top placement" made to a hundred brands is an obligation to
honour and track, for very little extra yield.

What is worth adding is the mechanism, because "it benefits both of us" is
what every publisher says. One line does it, and the second half is a
benefit to THEM rather than to us:

> A shared public code is scraped onto forty sites within a day, and when it
> converts you cannot tell which partner earned it. A code only we have means
> our page is the only place it exists, so it ranks and it gets shared — and
> every redemption is cleanly attributable to us.

Clean attribution is something an affiliate manager is measured on, and a
shared code makes their own reporting mushy. It is a real argument for them,
not a dressed-up version of the ask.

A brand that cannot issue an exclusive usually *can* issue a higher-value
version of a public code, or an earlier start on a seasonal sale. Ask what
they can do rather than yes-or-no.

## Section 2 — Who to go back to

Dull and the most valuable section in six months, when the code dies and
nobody knows who to email.

| Ask | Why |
| --- | --- |
| Affiliate manager name and email | Not `info@`. The person measured on your performance. |
| Affiliate network, and their advertiser ID on it | So offers can be pulled automatically later instead of asked for. |
| Your affiliate link or tracking parameter | — |
| Commission rate | Yours alone. It decides which pages get effort. |
| Who signs off on copy | Saves a week when something needs changing. |

## Section 3 — The facts no network carries

This is the part that makes the page worth reading, and the part the brand
can answer in two minutes while nobody else can answer at all. Every field
here already exists in the merchant record.

**Shipping**

| Ask | Maps to |
| --- | --- |
| Which US states will you NOT ship to? | `restricted_states` |
| Any other shipping restrictions | `shipping_restrictions` |
| Order processing time before dispatch | `processing_days` |
| Free shipping threshold | `free_shipping_info` |
| Link to your shipping policy | `shipping_policy_url` |

**Age and compliance** — the questions readers actually arrive with, and the
ones you cannot answer from a feed.

| Ask | Maps to |
| --- | --- |
| Do you age-verify at checkout, and how? | `age_verification_required`, `age_verification_method` |
| **Is an adult signature required at delivery?** | `do_they_id_on_delivery` |
| Link to your age policy | `age_policy_url` |

**Returns and payment**

| Ask | Maps to |
| --- | --- |
| Return window in days | `warranty_days` |
| Returns in one sentence | `return_policy_summary` |
| Link to your returns policy | `returns_policy_url` |
| Payment methods accepted | `payment_methods` |

**The page itself**

| Ask | Maps to |
| --- | --- |
| One or two sentences on what you sell | `brand_summary` |
| Best ways to save at your store | `best_ways_to_save` |
| Product categories you want to be found for | `merchant_category` taxonomy |
| Logo, PNG or SVG, square if possible | `brand_logo_url` |
| Social profile links | `social_links` |
| Contact page URL | `contact_page_url` |

## What NOT to ask

- **Anything a network already gives you.** Public codes, logos and
  destination URLs come down the CJ, Awin or Impact API on a schedule. Asking
  wastes the one favour you get.
- **Marketing copy.** It arrives as a press release, it reads like one, and
  it is near-identical to what they sent every other site. Ask for facts and
  write the prose yourself.
- **Anything you would not publish.** Do not collect what you have no use
  for.

## Provenance

A brand's answer is a statement by the brand, not by their website, and a
reader cannot check it. That is a different thing from a fact read off their
shipping page, so it is recorded differently:

- `verification_method` — "confirmed by brand, December 2026"
- `fact_last_verified` — the date
- the editorial block then tells the reader which it was

Where a brand's answer contradicts their own published policy, the published
policy wins and the discrepancy is worth raising with them: usually one of
the two is out of date and they will want to know.

## Where the form should live

Use a form plugin — Fluent Forms, WPForms, Gravity — rather than anything
hand-built. They handle validation, conditional logic, file uploads for the
logo, spam, and notification emails, and none of that is worth writing again.

What this plugin should do is the other half: take a submission and create a
**draft** merchant plus **draft** offers for review. Nothing a brand submits
should publish itself.

Until that exists, point the form's notification at an inbox and paste the
rows into the import sheet. The field names above are the import columns, so
nothing is lost in the meantime.

## Before sending it to anyone

Nothing to settle, deliberately. The exclusive ask is the same sentence for
every brand and promises no specific placement, so there is no per-brand
arrangement to remember or honour later.
