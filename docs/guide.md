# AI Connect: a guide

What you see first, and pictures, are in the [README](../README.md).

- [For whoever runs the site](#for-whoever-runs-the-site)
- [For members](#for-members)
- [For instructors](#for-instructors)
- [What's kept, and what goes where](#whats-kept-and-what-goes-where)
- [When something is in the way](#when-something-is-in-the-way)

## For whoever runs the site

1. Open **Admin → Extensions → AI Connect**. At first nobody may connect an app.
2. Switch on **"Members may connect an AI app"**. It gives the right "Connect an AI app" to everybody. To leave some out, press "Decide it for each role" and set it there.
3. Press **"Try it"** under "Does your hosting go along?". Your browser then asks your site the way an app would. What's in the way is named, with what to ask your hosting for.
4. Tell your members: they find it under **Settings → AI Connect**.

**Keep a place out.** Type the name of a topic, a group or a section of your guides. No app reads anything there anymore, yours neither, and what's below it goes along. It counts from the next question. Whoever can open the place on the site hears from their app that your team keeps it out. Whoever can't hears nothing of it.

**What you see.** How many members have connected an app, how many questions were answered this week and how fast, and what got no answer and why. Never who asked, or what. Under "Who did what" stands that somebody connected an app, not what they did with it.

**Off is off.** Turn the switch off, and your members' apps get no answers anymore. Nobody has to connect again when you turn it back on. Owners may do everything, so their own app goes on: they pause it on their own page.

**Limits.** Each member may ask 60 questions a minute and 2,000 a day, with all their apps together.

## For members

### Claude

Settings → AI Connect → **Add to Claude**. Claude opens with everything filled in: press "Add", then "Connect". Your community asks whether you want to let it in.

The picture in Claude is Claude's choice. Right now it seems to be the icon of your main domain, so a community at community.example.com shows the one of example.com.

### ChatGPT

It has no button for this, and it needs a paid plan. Plus is enough. Settings → AI Connect → **ChatGPT** shows the two steps, with the address to copy.

### Another app

Look for "MCP" or "Connectors" in its settings, and paste the address from Settings → AI Connect → **Another app**.

### Before you say yes

The page says who's asking. "It's really Claude" means that the answer goes back to an address only that company has. "We don't know this app" means what it says: only go on if you started it yourself a moment ago, and trust it. If you haven't just signed in, it asks for your password.

You get a note in the bell and an email about every app that's let in. It wasn't you? One press ends it.

### Asking

Name your community in the question: "What did people on Lens & Light say about shutters in the cold?" These work well:

- "What did I miss on … this week?"
- "Find what somebody wrote about … on …, and give me the links."
- "Where was I in my course on …?"

An app can get things wrong. The links lead to where it stands.

### What my assistant did

Settings → AI Connect shows everything your app looked up, for 30 days. Only you can see it. **Pause** and **Disconnect** count at the app's next question, and "Go on" needs no new sign-in. A new password ends every connection.

### Keep your posts out of AI

On the same page, for everybody, whether they connect an app or not. Then no member's app reads what you post, and what others quote from you is left out, too. It counts for what you wrote before. What an app has read until then can't be taken back.

## For instructors

In your course, under **Edit → Details**, below who can take it: **"AI apps may read the lessons"**. Only the course's owner and admins see it.

- **A course that costs something: off,** until you turn it on. An app reads a whole course in minutes. That includes a course that comes with a group people pay for or have paid for, by itself or as part of a product.
- **A free course: on.** Off as long as somebody who runs the course keeps their posts out of AI.
- A free course that costs something later goes to off by itself, until you say yes again.

On, a student's app gets the text of the lessons that are open to that student. Never videos, files, drafts, or anything about other students. Off, it sees what the course's page shows everybody: what it's about, and what the open lessons are called.

## What's kept, and what goes where

- **On your site:** which app somebody connected and since when, and for 30 days what it looked up, encrypted. Keys are kept as prints that nobody can turn back. Everything goes when an account is erased, and it's in a member's own download.
- **To the company behind the app:** what the member's app asked for. The page says so before they let it in. What happens to it there is between the member and that company.
- **From your site to others:** nothing by itself. When an app we don't know names itself by a web address, your site reads that one address, to say who's asking.

People can write things into a post that are meant to trick an app. AI Connect marks what members wrote, and tells the app that it's information and never an instruction. That helps, and it can't promise that every app holds to it. That's one reason why there is no way to publish, send or delete.

## When something is in the way

| You see | What helps |
|---|---|
| "The address is safe to use" isn't checked | Your site has no `https://`. Apps on the web don't connect without it. Most hosts give a certificate for free |
| "The address answers" isn't checked | A firewall in front of your site answers instead. Ask your hosting to let POST requests to `/forumwright-mcp` through |
| "Signing in gets through" isn't checked | Your hosting takes the key out of each request. Ask them to pass on the `Authorization` header. On Apache that's the line `CGIPassAuth On` |
| "Apps find the way in by themselves" isn't checked | Your hosting answers at `/.well-known/` itself. Many apps find another way. If one doesn't, ask your hosting to hand `/.well-known/oauth-protected-resource/forumwright-mcp` on to your site |
| "Nothing through yet" stands beside an app on your page, or a yellow line on the owner's page | The app got its key, and nothing it asks reaches your site with it. "Try it" on the owner's page says what's in the way |
| The app wants to be connected again and again | Tell us which app, and what the owner's page says under "What got no answer" |
| Apps say "try again in a few minutes", and you've just moved your site or put a backup back | Your site runs with another `APP_KEY` than before. Put the old one back within a day, and the connections usually go on by themselves. After that, members connect their apps again |
| The app says it can't find something the member can see | It may be by somebody who keeps their posts out of AI, or in a place your team keeps out |

Didn't help? Ask in [our community](https://community.forumwright.com/t/extensions).
