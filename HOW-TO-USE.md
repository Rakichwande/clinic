# How to use this pack
1. Create the Laravel project first (React starter kit, Pest, MySQL) and commit it.
2. Copy these files into the project folder. Keep the .github folder (it may be hidden). If a file
   already exists, such as copilot-instructions.md, add this content to it instead of replacing it.
3. Open the project folder in VS Code and sign in to Copilot.
4. In Copilot Chat, choose agent mode, type /phase1-access and send.
5. Read the changes, run the commands and the tests.
6. If it works, tell Copilot, check PROGRESS.md is ticked, then commit.
7. Start a new chat and run the same command again for the next task.

Stuck? Use /fix, or bring the error and the file to another AI. Use /review before finishing a phase.
Low on allowance? Stop using chat and write code with completions, following the task in PROGRESS.md.
If the / commands do not appear, attach the prompt file to the chat by hand.

## Before running tests
Create an empty MySQL database once: `CREATE DATABASE clinic_test;`
Tests erase it on every run. Keep real or demo data elsewhere.
