# AutoSage AI

**Describe your car problem. Know what to do next.**

AutoSage AI is a website that helps car owners. You type what your car is doing, and it tells you the likely fault, how urgent it is, what the repair may cost and what to try first.

- **Live website:** https://icy-chocolate-antelope-30.hostingersite.com
- **Supervisor:** Miss Shehla Saeed

---

## 1. The idea in one minute

A car makes a strange noise. Most people don't know three things:

1. Is it safe to drive?
2. How much will it cost?
3. Who can fix it?

AutoSage AI answers all three. Example:

> **You type:** "When I press the brake, the steering shakes"
>
> **It answers:** Warped or scored brake discs. Fix this week. Rs 8,000 to Rs 40,000.

You can write in English or in Roman Urdu ("gari start nahi ho rahi").

---

## 2. What the website can do

| Feature | What it means |
|---|---|
| **AI diagnosis** | Finds the likely fault from your own words |
| **Choose a part** | Click a part of the car if you don't know what to write |
| **Urgency level** | Stop driving, Fix this week, or Can wait |
| **Cost estimate** | A rough price range in rupees |
| **Steps to try** | Simple checks you can do at home |
| **Personal answer** | Uses your car's age, fuel, gearbox and service history |
| **Reminders** | Tells you when oil, battery, brakes and more are due |
| **Mechanic booking** | Find a mechanic by problem and city, then book a visit |
| **Admin page** | Manage bookings and mechanics |

---

## 3. How the AI works, in easy words

Think of a student preparing for an exam. The student reads many solved examples. In the exam, they see a new question and think: "This looks like the ones I studied."

AutoSage does the same:

1. **Learn.** It studied 1,029 example complaints. Each one is labelled with the right fault.
2. **Read.** You type a sentence. It keeps the useful words, like *brake*, *steering*, *shakes*.
3. **Compare.** It checks which faults usually go with those words.
4. **Rank.** It gives a score to all 43 faults and shows the best matches.
5. **Adjust.** If you saved your car, its details change the scores. If your battery check is overdue, a battery fault becomes more likely.

The method is called **Naive Bayes**. It is a basic machine learning method that works with probability (how likely something is). It runs on our own server. It does not send your text to ChatGPT or any other AI service.

### A real example

Complaint: "car not starting"

| Likely fault | No car saved | Saved car with an overdue battery check |
|---|---|---|
| Weak or dead battery | 63% | **72%** |
| Fuel pump or blocked filter | 23% | 16% |
| Timing belt or chain | 6% | 6% |

### How accurate is it?

| Test | Result |
|---|---|
| Right fault is the first answer | **75%** |
| Right fault is in the top three | **90%** |
| Right part of the car | **84%** |

We used **5-fold cross-validation**: split the examples into 5 groups, train on 4, test on the 1 it has not seen, and repeat until every group has been tested.

**Be honest about this:** the example sentences were written for this project. They were not collected from real customers, so real results may be lower.

---

## 4. Tools used

| Part | Tool | Job |
|---|---|---|
| What you see | HTML, CSS, JavaScript | Pages, design and the car drawing |
| Behind the scenes | PHP | Handles forms, accounts and bookings |
| AI model | Naive Bayes, written in PHP | Finds the likely fault |
| Data storage | SQLite (can change to MySQL) | Saves users, cars and bookings |
| Hosting | Hostinger | Puts the website online |

**How it was made:** the code, example sentences and design were created with the help of an AI coding assistant (Claude), following the project description.

---

## 5. What is in each file

```
AutoSage AI/
├── README.md                   This file
├── AutoSage AI Presentation.pptx   The class slides
├── upload.sh                   Uploads the website to the server
├── autosage-upload.zip         The whole website in one zip
└── site/                       THE WEBSITE
    │
    │   PAGES A VISITOR SEES
    ├── index.php               Home page, where you type the problem
    ├── result.php              The answer: fault, urgency, cost, steps
    ├── register.php            Create an account
    ├── login.php, logout.php   Log in and log out
    ├── dashboard.php           "My garage": cars, reminders, bookings
    ├── vehicle.php             Add a car and log its services
    ├── mechanics.php           Find a mechanic
    ├── book.php                Book a visit
    │
    │   PAGES FOR THE OWNER
    ├── admin.php               Manage bookings and mechanics
    ├── setup.php               Creates the first admin, then switches off
    │
    │   SMALL HELPERS
    ├── api.php                 Lights up the car part while you type
    ├── cron.php                Sends reminder emails (off for now)
    │
    ├── inc/                    THE BRAIN
    │   ├── model.php           The Naive Bayes AI
    │   ├── diagnose.php        Joins the AI result with your car's details
    │   ├── faults.php          The 43 faults: causes, steps, costs
    │   ├── service.php         Works out which service is due
    │   ├── db.php              Creates and talks to the database
    │   ├── layout.php          Shared header, footer and car drawing
    │   ├── boot.php            Starts every page, handles security
    │   └── config.php          Settings (PRIVATE, never share it)
    │
    ├── ml/                     THE TRAINING
    │   ├── dataset.csv         1,029 example complaints
    │   └── train.php           Trains and tests the model
    │
    ├── data/                   THE MEMORY
    │   ├── model.json          What the AI learned
    │   └── (database)          Created on the server by itself
    │
    └── assets/                 THE LOOK
        ├── style.css           Colours, fonts, layout
        ├── app.js              Live typing and clicks
        └── icon.svg            Browser tab icon
```

**If you only remember four files:** `index.php` (asks), `model.php` (thinks), `faults.php` (knows), `result.php` (answers).

---

## 6. What happens when you press "Find the problem"

```
You type a problem          index.php
        ↓
AI scores all 43 faults     inc/model.php
        ↓
Your car adjusts scores     inc/diagnose.php
        ↓
Fault details are added     inc/faults.php
        ↓
The answer is saved         database
        ↓
You see the result          result.php
```

---

## 7. What the database saves

| Table | What it keeps |
|---|---|
| `users` | Names, emails, scrambled (hashed) passwords |
| `vehicles` | Cars and their details |
| `services` | Service history |
| `diagnoses` | Problems typed and answers given |
| `mechanics` | Workshops |
| `bookings` | Visits requested |
| `reminder_log` | Reminder emails already sent |
| `login_attempts` | Wrong logins, to stop password guessing |

---

## 8. Safety

- Passwords are hashed, so nobody can read them, not even the admin.
- After 8 wrong passwords, that login is paused for 15 minutes.
- Each person can only see their own cars, results and bookings.
- Private files (settings, database, training data) can't be opened from the web.

---

## 9. What it can't do yet

- It gives a suggestion, not a guarantee. A mechanic must confirm serious faults.
- Repair costs are rough estimates.
- The mechanics marked "Example listing" are not real workshops.
- Reminders show on the website. Reminder emails are not switched on.

**Next ideas:** train on real complaints from workshops, add photo and sound input, add real mechanics with reviews, make a mobile app.

---

## 10. Questions your teacher may ask

**Is this real AI, or just if-else rules?**
The main diagnosis is real machine learning. The model learns word patterns from examples. A few simple rules then adjust the result using the car's details.

**Why did you choose Naive Bayes?**
It is simple, fast, works well on short text and small data, and runs on normal hosting.

**Why is it called "naive"?**
It treats each word as separate from the others. That is not fully true in real language, but it still works well.

**Why not use ChatGPT?**
Our model is free to run, keeps user text on our own server, and we can explain how it decides.

**How do you know it works?**
With 5-fold cross-validation. It was right first time 75% of the time on sentences it had not seen.

**What if it is wrong?**
It shows other possible causes, warns if one of them is dangerous, and tells the user to see a mechanic.

**What if someone types nonsense?**
It does not guess. It asks for more detail.

**Where did the data come from?**
The example sentences were written for this project with AI help. Real customer data is the next step.

**Did you use AI to build it?**
Yes, an AI coding assistant helped write it. Be ready to explain sections 3 and 6 in your own words.

---

## 11. Run it on your own computer

You need PHP installed. Open a terminal in the `site` folder and type:

```bash
php -S localhost:8000
```

Then open http://localhost:8000 in your browser.

To train the AI again after changing `ml/dataset.csv`:

```bash
php ml/train.php
```
