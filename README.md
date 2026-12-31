<h1 align="center"><img src="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/ai-connect.svg" alt="" width="112" height="112"><br>AI Connect for Forumwright</h1>

<p align="center"><strong>Your members ask the AI app they already use about your community.</strong><br>It sees what they see. It can't publish, send or delete anything.</p>

<p align="center"><a href="https://forumwright.com">Forumwright</a> · <a href="https://community.forumwright.com">Our community</a> · <a href="docs/guide.md">The guide</a> · <a href="CHANGELOG.md">What changed</a> · <a href="https://community.forumwright.com/t/extensions">Help</a></p>

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/mine-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/mine.webp" alt="A member's page: Claude is connected, with Try it, Pause and Disconnect, and below it everything the app looked up today" width="860"></picture></p>

"What did people say about shutters in the cold?" "What did I miss this week?" "Where was I in my course?" Members ask that where they ask everything else, and the answer comes from your community, with links to where it stands.

**This is the first version, and it's new.** [What isn't there yet](#not-there-yet) stands below.

## What an app can do

- **Find:** discussions, group posts and guides, by words, by member or by time.
- **Read one thing completely:** a discussion with its best answer first, a guide, a course's outline, a lesson.
- **"What did I miss?"** Who answered or mentioned them, what's new where they take part, and which questions nobody has answered yet.
- **"Where was I?"** Their courses, how far they are, and what comes next.

It's all reading. There's no way for an app to publish, to send or to delete.

## What it never gets

- Anything its member can't open on your site. It asks the same rules as every page, at every single question.
- Private messages, the email addresses of accounts, reports, hidden posts, and posts that wait for approval.
- What others ask or learn in a course.
- Posts of members who keep theirs out of AI. Everybody has that switch, whether they connect an app or not.

## Letting an app in

Signing in happens on your site, so the app never sees a password. The page says who's asking: "It's really Claude", or that we don't know this app.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/let-in-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/let-in.webp" alt="The question Let Claude in? It says that it's really Claude, that it will read what the member can read, and that it never publishes, sends or deletes" width="860"></picture></p>

Every member sees what their app looked up, and only they do. "Pause" and "Disconnect" count at its next question.

## You decide

- **Who may connect an app.** At first nobody. One switch lets every member, or you decide it for each role.
- **What stays out:** a topic, a group or a section of your guides, with everything below it.
- **Your instructors decide about their lessons.** In a course that costs something, apps read none until its owner turns it on.
- **Does your hosting go along?** One press tries it, and says what to ask your hosting for if something is in the way.

<p align="center"><picture><source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/owner-dark.webp"><img src="https://raw.githubusercontent.com/forumwright/ai-connect/main/.github/pictures/owner.webp" alt="The owner's page: how many members have connected an app, how many questions it answered this week and how fast, one switch for everybody, and which apps they use" width="860"></picture></p>

You see how much it's used and what fails. You never see who asked, or what.

## Which apps

It speaks MCP, the open standard for this, in its versions from March 2025 to July 2026.

- **Claude,** on the web: tried with a real account, from connecting to pausing and going on.
- **ChatGPT,** on the web: tried with a real account, from connecting to renewing its key. It needs a paid plan, and Plus is enough.
- **Others** that speak MCP should work, too, and we haven't tried them. The page then says that we don't know the app.

Did you try one? [Tell us how it went](https://community.forumwright.com/t/extensions).

What an app has asked for is sent to the company behind that app. The page says so before anybody lets it in.

## Install

AI Connect is free, and it needs **Forumwright 0.1.2 or newer**. Older versions say "not compatible". In your site, open **Admin → Extensions → Browse**, look for **AI Connect** and install it. Or on the command line, in Forumwright's folder:

```bash
composer require forumwright/ai-connect
```

Then turn it on under **Admin → Extensions**, open **AI Connect** there, and switch on "Members may connect an AI app". Members find it under **Settings → AI Connect**.

Apps on the web need an address that begins with `https://`. Nothing has to run all the time: each question is one short visit, like opening a page.

## Not there yet

- **Private messages.** They're planned as a choice of each member for each app, with a line in the conversation that tells the others.
- **Drafts.** An app can't write anything, not even something its member would post.
- **What other extensions bring,** such as events.
- Nobody outside of our team has checked its security.

What comes first is up to you: say it in [our community](https://community.forumwright.com/t/feature-requests).

## Light on your server

With 20,000 discussions and 64,000 replies on MariaDB, no answer took the server longer than 0.25 seconds in our tests.

Tested on SQLite, MariaDB, MySQL and PostgreSQL. It passes the [official tests for MCP servers](https://github.com/modelcontextprotocol/conformance) that apply to it: the ones for signing in, starting, tools, headers and errors, not the ones for things it doesn't offer.

## Bugs and ideas

Tell us in our community: [bugs](https://community.forumwright.com/t/bugs), [ideas](https://community.forumwright.com/t/feature-requests), [help](https://community.forumwright.com/t/extensions). You found a way past one of its rules? Please don't post that, but write to security@forumwright.com.

## License

[MIT](LICENSE.md). It uses [laravel/mcp](https://github.com/laravel/mcp), which is MIT, too. Claude, ChatGPT and other names belong to their companies, who have nothing to do with this extension.
