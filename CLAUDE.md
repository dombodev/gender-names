# Gender Names — Claude Code entry point

@AGENTS.md

This file only imports `AGENTS.md`, the cross-tool source of truth. When a
repo has a `CLAUDE.md`, Claude Code reads it *instead of* `AGENTS.md`, so the
import above is what makes `AGENTS.md` load — a plain "read AGENTS.md" sentence
does not. Don't add content here.
