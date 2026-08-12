# Tilottama Homes — Demo Runbook

How to bring Homora CRM up, what to click, what to say, what to avoid, and how to close.

Everything in this document was verified by running the app end to end: fresh install,
migrate, seed, and every one of the 17 screens loaded in a real browser. Notes marked
**⚠** are things that will bite you on stage if you don't plan around them.

---

## 1. Setup before you leave

Do this **while you still have good internet** — the install pulls dependencies.

### Option A — SQLite (fastest, no DB server; this is the verified path)

```bash
cp .env.example .env
# in .env: set DB_CONNECTION=sqlite and comment out DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD
touch database/database.sqlite

composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

### Option B — MySQL (matches production)

Same steps, but leave `DB_CONNECTION=mysql` and create the database first
(`CREATE DATABASE homora_crm;`). Everything else is identical.

### Option C — Docker

```bash
docker compose up -d --build
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app npm run build   # http://localhost:8080
```

### Two .env changes that make the demo smoother

```env
APP_DEBUG=false          # a stray error shows a clean message, not a stack trace
PHP_CLI_SERVER_WORKERS=4 # artisan serve is single-threaded by default; the SPA fires
                         # several API calls per page and they queue behind each other
```

### Make the demo data tell a better story (30 seconds, worth it)

Out of the box, *Today's Follow-ups* on the dashboard is empty and nothing is overdue —
which quietly kills the strongest talking point you have. Fix it:

```bash
php artisan tinker --execute="
use App\Models\FollowUp; use App\Models\Visit;
FollowUp::where('status','pending')->orderBy('id')->first()?->update(['due_at'=>now()->subDays(2)]);
FollowUp::where('status','pending')->orderBy('id','desc')->first()?->update(['due_at'=>now()->addHours(4)]);
Visit::where('status','scheduled')->orderBy('id')->first()?->update(['scheduled_at'=>now()->addHours(3)]);
"
```

Now you have one overdue follow-up, one due today, and a site visit today.

### Pre-flight checklist

- [ ] `http://localhost:8000` loads the login page
- [ ] Login works: `admin@tilottamahomes.com.np` / `password`
- [ ] Dashboard shows 12 leads, revenue, and unit counts — no empty cards
- [ ] Browser zoom 110–125% for readability; **on Lead Board drop to 67–80%** — there are
      11 pipeline columns and only 4 fit at normal zoom
- [ ] Clean browser profile, notifications off, personal bookmarks hidden
- [ ] **Safety net:** screen-record a 5-minute run of the full flow. If the laptop or
      their projector misbehaves, you still have a demo.

> The demo runs entirely on your laptop. No internet needed at their office.

### Logins

| Role | Email | Password |
|---|---|---|
| Owner / Admin — Rajesh Sharma | `admin@tilottamahomes.com.np` | `password` |
| Sales Manager — Sunita Gurung | `sales.manager@tilottamahomes.com.np` | `password` |
| Sales Executive — Anil Thapa | `anil@tilottamahomes.com.np` | `password` |
| Accountant — Maya Shrestha | `accounts@tilottamahomes.com.np` | `password` |

Stay logged in as **admin** for the whole demo (see §5 on why not to switch roles).

---

## 2. What is actually in the demo data

| Thing | In the demo |
|---|---|
| Organisation | Tilottama Homes, Pokhara, NPR, Asia/Kathmandu |
| Users | 7 staff across 6 roles |
| Project | **Tilottama Residency** (TR-01), Lakeside — Tower A, 5 floors, 20 units |
| Units | 3 sold · 3 reserved · 1 blocked · 13 available; NPR 37.5 L – 85 L |
| Leads | 12, spread across every pipeline stage, each scored and assigned |
| Customers | 5, converted from leads |
| Visits | 4 (2 completed with check-in) |
| Follow-ups | 6 across call / WhatsApp / email |
| Booking | **BK-TILO-001** — unit A-101, NPR 37.5 L total, 1 L discount, 5 L booking amount |
| Payments | RCP-001 and RCP-002, NPR 10 L collected, NPR 5 L outstanding |
| Campaign | Facebook Spring Campaign 2026 — budget NPR 1.5 L, spend NPR 45 K |
| Automation | "Auto follow-up on new lead" — **this one fires live, see step 4** |

Say this once, early:

> *"This is sample data shaped like your business — your project, your city, your currency.
> On day one we load your real projects, units and leads."*

**⚠ Empty by default:** Documents and Tasks. Don't open them cold. Step 4 fills Tasks for
you; skip Documents unless you want to upload a file live.

---

## 3. Opening line

Lead with the problem, not the software:

> *"Right now your leads come from Facebook, phone calls and walk-ins, and they live in
> WhatsApp chats, diaries and Excel. When a salesperson is busy — or leaves — that lead is
> gone and nobody knows it happened. This is one place where every lead, visit, booking and
> payment lives, and you can see all of it without asking anyone."*

---

## 4. The demo flow — 20 to 25 minutes

### 1 · Dashboard — the owner's morning screen · 2 min
Total leads, new this month, revenue collected, hot leads. Then the pipeline chart, top
sources, unit availability, today's follow-ups.

> *"Ten seconds each morning, instead of calling three people to find out where you stand."*

**⚠** The Revenue KPI renders as `1000000` without separators on this card (every other
screen formats it properly). If it bothers you, lead with Total Leads and come back to
revenue on the Payments screen where it reads `NPR 500,000`.

### 2 · Leads list · 2 min
Filters by status, source and owner; search; the AI score column.
Point at **Import CSV** — *"your existing Excel list comes in on day one."*

### 3 · Lead Board — the drag moment · 3 min
Zoom out first. Drag a lead from *Contacted* to *Qualified*. It saves instantly.

> *"Your sales manager runs Monday's meeting off this board. Nothing hides in a diary."*

### 4 · Create a lead live — the best 90 seconds in the demo
**New Lead** → name "walk-in customer", phone, source **Walk-in**, budget 65,00,000,
priority **High**. Save. Three things happen at once, and you should call each one out:

- the lead gets an **AI score immediately** (a high-budget walk-in scores ~79)
- an **automation rule fires**: a follow-up call is created and scheduled
- a **task** is created for the executive to review the lead

Then open **Follow-ups** and **Tasks** — both now show the records the system just made.

> *"Nobody typed those. A lead came in, and the system already decided who calls, what to
> do and by when."*

### 5 · Lead detail · 2 min
Open the lead you just dragged in step 3 → the **Timeline** shows the status change with
timestamp. Show the Notes and WhatsApp tabs.

> *"Every status change, call and note is stamped with who did it and when."*

**⚠** Timelines are empty for the seeded leads — activity only starts when someone acts.
That's why you show the lead *you* just touched, not a random one.
**⚠** *Convert to Customer* only appears on unconverted leads — use one from the lower half
of the list, not the first five.
**⚠ Do not press Send on the WhatsApp tab.** No Meta credentials are configured, so it
returns an error. Show the tab, describe it, move on.

### 6 · Projects and inventory · 2 min
Tilottama Residency → Tower A → 20 units with type, area, price and availability badges.

> *"Two executives can't sell the same flat. Availability is the same number for everyone."*

**⚠** Unit sizes and types are generated, so a 1BHK may be listed larger than a 2BHK. If
someone notices: *"placeholder inventory — we load your real unit sheet on day one."*

### 7 · Visits and follow-ups · 2 min
Today's site visit, check-in on arrival, and the overdue follow-up you created in setup.

> *"This is where builders lose money — a lead nobody called back. Here it can't stay quiet."*

### 8 · Booking → Payment — the money story · 3 min
Booking BK-TILO-001: unit, customer, total, discount, booking amount. Then Payments:
receipts RCP-001 and RCP-002, and **Outstanding NPR 500,000** in the corner.

> *"Your accountant sees exactly who owes what and by when — no separate register."*

### 9 · Campaigns and Reports · 2 min
Facebook Spring Campaign with budget vs spend and ROI. Then Reports → **Export Leads**
downloads a CSV that opens in Excel.

**⚠** Reports revenue is month-to-date; the Dashboard figure is all-time. They will differ.
If asked: *"this one is filtered to this month."*

### 10 · Users and Settings · 2 min
Users screen: seven people with their roles listed against them.
Settings: their organisation profile, then the Facebook Lead Ads and WhatsApp Cloud panels
with the webhook URLs.

> *"When we connect your Facebook page, a lead form submission becomes a lead here in
> seconds. Replies from WhatsApp land on that lead's timeline."*

**⚠** A `super@homora.test` row is visible in the user list. If they ask, it is your
platform support account, and it can be removed for their instance.

---

## 5. Be honest about these — before they find them

Saying these first builds more trust than any feature.

| Topic | The honest line |
|---|---|
| **Roles and permissions** | The role model is real — 6 roles, per-permission, per-organisation. **But visibility is not yet narrowed per role: a sales executive can currently see all leads and payments, not just their own.** Enforcement is in place on leads, customers and bookings; it is not yet applied across every module. Say: *"Roles are set up and permissions are enforced on the core sales records. Locking each role down to exactly their own records is the first thing we finish in the pilot."* **Do not demo by logging in as Anil** — it would show him seeing everything. |
| **AI lead score** | *"Today it's a scoring rulebook — budget, source, priority, project interest. It works from day one and it's tunable. A learning model comes once we have your real history."* |
| **Facebook / WhatsApp** | *"The plumbing is built and tested. Going live needs your Meta Business account, page access, a verified WhatsApp business number and Meta's template approval — that's Meta's process, roughly 1–2 weeks."* |
| **Automation** | Auto-assign and auto follow-up work (you'll have just shown it). A visual rule builder is roadmap. |
| **Notifications** | In-app today; email and WhatsApp alerts arrive with the live integration. |
| **Reports** | CSV export today, opens straight in Excel. Formatted PDF is a fast add. |
| **Nepali calendar / language** | English and AD dates today. BS dates and Nepali labels are planned — ask them now whether it matters for their paperwork. |
| **Mobile** | Works in a phone browser. A dedicated app is a later phase. |
| **This instance** | *"Running on my laptop with sample data. Hosting, backups and your real data are the next step."* |

Never say "already live with Facebook" or "the AI predicts who will buy". If you don't know
something: *"I'll confirm and send it to you today"* — then actually send it.

---

## 6. Questions they will ask

**"Where is our data? Can others see it?"**
Your own organisation space, separated at the database level, role-based access, and every
change written to an audit log. Hosting can be a Nepal/India region server or your own.

**"Can we move our existing Excel leads in?"**
Yes — CSV import for leads. Projects, units and customers are loaded during onboarding.

**"What if the internet goes down?"**
It's a web system, so it needs internet like your email does. Data lives on the server, so
nothing is lost, and it works on phones as a fallback.

**"How long to go live?"**
Core CRM with your data in ~1–2 weeks. Facebook/WhatsApp once Meta approves your business
assets. Then a two-week pilot with two executives before full rollout.

**"How much?"**
Have the number ready before you walk in. Frame it against one lost booking.

**"Will my sales team actually use it?"**
That's why the pilot is two executives on their real leads, on their phones, with only the
screens they need. If they don't use it, it isn't working, and we fix that before rollout.

---

## 7. Closing — ask for three things

1. **A pilot decision** — two executives, two weeks, real leads.
2. **Their data** — project and unit sheet, current lead list, staff names and roles, logo.
3. **Meta access** — Facebook page and WhatsApp business number, so integration setup runs
   in parallel with Meta's approval.

Then: *"Give me your top five 'this must work differently' items."* Write them down in front
of them and send a summary the same day.

---

## 8. If something breaks mid-demo

| Symptom | Do this |
|---|---|
| Blank page or API errors | `php artisan optimize:clear`, refresh, keep talking |
| Login fails | `php artisan migrate:fresh --seed` — 30 seconds, wipes and reseeds |
| Styling looks broken | `npm run build`, then Ctrl+Shift+R |
| Anything unrecoverable | Switch to the recording: *"local setup — here's the same flow recorded"* |

Never debug in front of a client for more than 30 seconds.
