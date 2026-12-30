---
name: kdvn-visitors-intro-video
description: "Intro video of KDVN Visitors for HCMC made 2026-12-28; where the source and render script live, what is open"
metadata:
  node_type: memory
  type: project
  originSessionId: 3f9f5319-6c15-43dd-ae62-eb9100357653
  modified: 2026-12-28T14:42:46.421Z
---

Intro video (58 s, 1080p, music + cues, English with Vietnamese lines, "A KDVN IT Hanoi product" on title, outro and footer) for introducing Visitors to HCMC.
Files (untracked, not committed): docs/mockups/kdvn_visitors-intro-video.html (scenes, driven by `setT(t)`) and docs/mockups/kdvn_visitors_intro.mp4.
Private artifact page: https://claude.ai/artifact/8kBgXFjWKnLW9szERUXWJZ (Thanh shares it himself).

**Why:** HCMC wants the same concept; the first video is outdated. Thanh said "Look good" to the picture.
**How to apply:** to change it, edit the HTML and re-render with headless Chrome (playwright-core, frames piped to ffmpeg, 24 fps) and remux the score (synthesised in node, no numpy on the Mac); the render scripts were in the session scratchpad and may be gone. Open: sound not yet heard by Thanh, "Current office" is a placeholder name, no voiceover (Thanh could record his own).
