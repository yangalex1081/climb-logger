# Climb Logger — UI Design (Milestone 2)

Reference copy of the Milestone 2 decisions, so the app and the database stay in step. The authoritative document is `Milestone_2.pdf`; the per-screen element tables live there.

## Platform

**Mobile-first web app.** Target users are climbers at gyms and outdoor crags, beginner through experienced, who want to track progress over time.

- **Mobile first** — climbers only have their phone at the wall, and a phone layout lets them log an attempt right after making it.
- **Web, not native** — runs in any phone browser with no app-store install, still works on a laptop for reviewing past sessions, and is faster for us to build for a first version.

Framework is still TBD; the platform decision is not.

## Screen ownership

| Owner | Screens | Figma |
| --- | --- | --- |
| Alex Yang | Log in, Sign up, Profile, Edit profile, My Gear, Add gear, Retire gear (+ the platform / target-user write-up) | [Login, Signup, Profile](https://www.figma.com/design/OTVPGPFgBVBT9PKrq2UoDP/Climb-Logger-%E2%80%94-Peijie-Ma-%E2%80%94-Locations---Problems?node-id=28-157&p=f&t=mrLIv7Lneu0KomAi-0) |
| Chenyue Han | New Session, Add Attempt, Session Detail, Session History | [Session Logging](https://www.figma.com/design/OTVPGPFgBVBT9PKrq2UoDP/Climb-Logger-%E2%80%94-Peijie-Ma-%E2%80%94-Locations---Problems?node-id=18-157&p=f&t=mrLIv7Lneu0KomAi-0) |
| Peijie Ma | Locations list, Location Detail, Problem Detail, Add Location, Add/Edit Problem | [Locations & Problems](https://www.figma.com/design/OTVPGPFgBVBT9PKrq2UoDP/Climb-Logger-%E2%80%94-Peijie-Ma-%E2%80%94-Locations---Problems?node-id=0-1) |
| Kushaal Latupalli | Home dashboard, Progress trends, Goals list, Create goal, Update goal | [Progress & Goals](https://www.figma.com/design/f6uda0xlVO9UoFNRqgam0O/Climb-Logger-%E2%80%94-Kushaal-%E2%80%94-iPhone-Progress---Goals?node-id=0-1) |

Navigation is a bottom tab bar: **Home · Sessions · Problems · Goals · More**. Profile, My Gear, and Progress trends live under *More*. The Log in and Sign up screens have no tab bar, since the user is not signed in yet.

## Validation the screens assume

These are UI-level expectations that the database should not contradict. Rule numbers refer to the business rules in [`../README.md`](../README.md).

**Accounts (Alex)**
- Every field on Sign up is required except `Phone` (rule 1). `Username` and `Email` must be unique (rule 2), and the error text does not say which field was wrong, so accounts cannot be guessed.
- `DOB` cannot be in the future. Weight, height, and wingspan are left out of sign-up and added later in Edit profile, so they are **nullable**.
- Weight/height/wingspan must be positive, in kg and cm.
- `Username` and `DOB` are shown on Profile but are not editable there.
- Gear: type, brand, model, and purchase date are required; `Cost` ≥ 0; purchase date not in the future; `RetiredDate` starts empty so new gear counts as in use.
- Retiring sets `RetiredDate` on the existing `USER_GEAR` row — it never deletes. Retired gear stays in the list. The same model can appear twice because each purchase gets its own `UserGearID` (rule 19).

**Sessions (Chenyue)**
- Location and Feeling are required; `Feeling` is 1–5 (rule 5).
- **A session is not saved on its own** — it is saved together with its first attempt, because every session must contain at least one attempt (rule 6).
- Add Attempt lists only *current* problems at the session's location (rules 8, 15). Problem and Outcome are required.
- `AttemptNumber` is filled in automatically so the climber cannot create gaps or duplicates (rule 9).
- Session Detail counts attempts, sends, and distinct problems **from the ATTEMPT rows** — nothing is stored twice. "Sends" means `flash` or `send`.
- The last remaining attempt cannot be deleted; to remove it you delete the whole session (rule 6).

**Locations & problems (Peijie)**
- `LocationType` is **gym** or **outdoor crag**, and the same two values drive the Type filter.
- The four address parts are grouped on screen but stay separate attributes.
- "Current" means `RemovedDate` is empty; "All" includes removed problems.
- Boulder grades show `VScale`; sport and trad show `YDS` or `FrenchGrade` (rule 13).
- `RemovedDate` cannot precede `SetDate` (rule 14); outdoor dates may be empty.
- Removing a problem preserves its historical attempts (rule 15). Tags cannot duplicate on a problem (rule 17).

**Progress & goals (Kushaal)**
- Home covers the **last 4 weeks** and shows boulder grades separately from route grades. Flash and send both count as success.
- Send rate is `(flash + send) / all attempts` in the filtered set. Each attempt counts once even when its problem matches several tags.
- Goals: style, grade, target date, and status are required; the grade must be compatible with the style (rule 13). `CreatedAt` and `UserID` are set automatically. `TargetDate` cannot precede `CreatedAt` (rule 24), but may be earlier than today.
- `AchievedDate` appears if and only if `Status` is `achieved`; choosing `active` or `abandoned` clears it (rule 23).
- A past target date does **not** change `Status` automatically — the climber updates it manually. Status is never computed from attempts.

## Consequences for the schema

Nothing here contradicts [`schema.md`](schema.md). Two things worth carrying into the table definitions:

1. `USER.Weight`, `Height`, `Wingspan`, and `Phone` are **nullable** — sign-up does not collect them.
2. `SESSION.SessionNotes` and `ATTEMPT.AttemptNotes` are optional free text, and Session Detail hides the notes block when empty — so `NULL`/empty is a normal state, not an error.
