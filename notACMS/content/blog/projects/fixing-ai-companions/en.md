---
title: "Fixing AI Companions Led Me to Accidentally Build a PID Controller for Language"
slug: "blog/fixing-ai-companions"
description: "How trying to fix AI companions led to building a 17K parameter homeostatic agent (URO) and discovering that efficient sequence modeling is essentially a PID controller."
date: 2026-03-25
category: projects
tags: [ai, architecture, machine-learning]
image: /media/fixing-ai-companions/featured.webp
image_alt: "Abstract representation of a control system"
template: blog/post
---

**TL;DR:** Tried to fix AI companions → built 17K param agent with homeostatic drives (URO) → needed better sequences → built K-operators → realized it's a PID controller → matched 10M param models with 250k params. Control theory > cargo-culting biology.

---

I tried AI companion apps. They were disappointing — not because they couldn't talk, but because nothing stuck. No real continuity, no persistent personality, no sense that anything mattered beyond the current prompt.

The failure mode was obvious: these weren't agents with internal state. They were pattern matchers pretending to remember you.

> "Fine, I'll build my own."

Armed with my 2017-era ML knowledge (which should have been a terrible idea), I started anyway.

Nine weeks later, that decision produced:

- a 17,408 parameter agent that learns grounded language from homeostatic drives (URO),
- a linear-time sequence architecture matching transformers at ~40× fewer parameters (K-operators),
- and the realization that I'd accidentally built a PID controller for language modeling.

This is how trying to fix AI companions led me there.

---

## The Problem: AI Companions Can't Actually Companion

The core issue with AI companions isn't conversational ability — modern LLMs can chat just fine. The problem is **state maintenance**.

A companion needs to:

- Remember your ongoing situations across days or weeks
- Maintain consistent personality traits and preferences
- Ground responses in accumulated shared context
- Actually care about things (or at least behave as if they do)

Current approaches fail because they're built on transformer architectures designed for one thing: predict the next token given recent context.

They have no persistent internal state, no drives, no genuine tracking of what matters. Every conversation starts from a context window and a system prompt.

Some systems try to patch this with "smarter RAG" — but that just means making the prompt bigger.

There's no *there* there.

This isn't just a sequence modeling problem — it's an **embodiment problem**.

These systems have no needs, no internal pressures, no reason to remember you beyond statistical correlation. At best, they optimize for "being helpful." At worst, they optimize for keeping you engaged.

Neither is the same as actually *caring*.

## Building URO: An Agent That Actually Needs Things

I started from neuroscience principles.

**Core idea:** What if the agent had actual homeostatic drives — hunger, thirst, tiredness, fear, pain?
And what if **speaking had physical consequences**?

Saying "food" when hungry reduces the hunger drive.
But speaking costs energy — it increases tiredness and thirst.
Now language isn't just output. It's **action under constraints**.

**North star:** The brain runs on ~20 watts. Why do I need a nuclear power plant to simulate basic goal-directed behavior?

---

The architecture I built (URO — *Ouroboros*) had:
- 6 continuous pressure values \([0,1]\): hunger, thirst, tired, fear, cold, pain
- A self-perception system: *perceived* pressures drift toward *actual* pressures (interoceptive inference)
- Homeostatic gating: internal state modulates which parts of the network activate
- Grounded vocabulary: 33 words, each tied to pressure relief or state description
- Embodied learning: grounding → imitation → reinforcement learning

**Parameters:** 17,408 total (~70 KB in float32)
**Training time:** ~10 minutes on a laptop CPU

---

### What It Learned

After training, the agent produced utterances like:

```
Hungry (0.9):           "hungry want food please"
See food:               "hungry want food please soon soon"  ← desperation
Tired (0.9):            "sleep tired"
Multi-need (H+T):       "sleep tired need food"              ← prioritization
Low hunger (0.15):      "want food"                          ← minimal expression
```

---

### Emergent behaviors I didn't program

- **Politeness:** Uses "please" only under certain high-urgency states
- **Urgency marking:** Repeats "soon" when seeing food while hungry
- **Energy conservation:** Uses fewer words when drives are low
- **Exploitation:** Discovered that repeating "sleep" triggers relief multiple times (yes, it gamed the system)

---

The agent wasn't following rules.
It was **optimizing for survival through communication** — and discovering pragmatic language strategies on its own.

This worked.
But URO needed better temporal processing — for both the pressure dynamics and the token sequences...

## The Auditory Cortex Insight

I started thinking about how auditory cortex processes sound.

It doesn't process individual samples one by one.
It processes **temporal windows** — short chunks of signal treated as a single structure.

A neuron's input isn't really a scalar.
It's a **pattern over time**.

---

**The idea:** What if neurons consumed matrices (temporal windows) instead of vectors (single timesteps)?

Instead of:
- process → step → process → step

you get:
- take a window → mix it all at once

---

I built this as a K-hierarchy with three layer types:

- **K0:** Normalize and scale
- **K1:** Feature-space mixing
- **K2:** Temporal mixing with learned kernels

K2 layers apply a learned kernel `K_base` that mixes information across time in a single operation.

Unlike attention (which computes `softmax(QK^T)V`), these kernels are:
- dense
- fixed-size
- and operate over the entire window directly

No pairwise comparisons. Just structured mixing.

---

*Narrator: I thought this was novel.*

It wasn't. Modern ML already does tensor operations like this all the time.

But coming at it from auditory processing led me to design the mixing differently —
and that part **did** matter.

---

The URO agent with K-operator temporal processing worked better.

And then the obvious question hit:

If this handles temporal sequences well…
what happens if I throw pure language modeling at it?

## The Language Modeling Detour

I asked ChatGPT:

> "Think I could try this on a real language modeling task?"

> "If your goal is language modeling, architectures without attention just don't work."

Maybe.
Let's find out.

---

**First training run: loss 1.58**
(character-level, ~68k parameters — still tiny)

Wait… that's actually pretty good?

---

I iterated:

- Added low-rank feature mixing (rank = 4 turned out sufficient)
- Added gating on `K_base` (to preserve causal structure)
- Added a learnable α on content mixing
- Fixed the decay formulation

---

**Final result:**
**loss 1.46, PPL 4.36 with ~250k parameters**

---

For reference:

- nanoGPT (standard PyTorch GPT): ~10M parameters
- K-operators: ~250k parameters
- **~40× fewer parameters, equivalent performance**

---

At that point, I assumed it might just be a Shakespeare quirk.

So I moved to a real benchmark.

---

**WikiText-2 (SentencePiece, unigram, vocab=8k):**
**PPL 19.99 ± 0.09**

In line with reported baselines (though comparing numbers across papers is surprisingly inconsistent — if you have clean references, I'd love to see them).

---

I published two papers on Zenodo (K-operators v1, v2) and moved on.

The architecture worked.

I just didn't fully understand *why*.

## The PID Controller Realization

A few weeks later, I started analyzing the learned kernels.

---

**K_base behavior:**
I initialized it two ways — learned decay vs uniform random.

Both converged to the **same final shape**.

That's a strong signal: there's a **preferred kernel structure** that gradient descent reliably discovers.

Looking closer, `K_base` computes weighted differences between positions.

That's… a **derivative**.
A measure of how the sequence is changing.

---

**Decay kernels:**
The `gamma` parameters create exponential decay.

Some channels remember long history (slow decay), others focus on recent context (fast decay).

That's **integration** — accumulation of past signal over time.

---

Then I ran into ROSA (Rapid Online Suffix Automation) in the RWKV Discord.

It provides direct access to the current input state, not just the accumulated history.

That's the **proportional** term — response to the current signal.

---

At that point it clicked:

**This behaves like a PID controller.**

- **P (Proportional):** ROSA — direct current input
- **I (Integral):** Decay kernels — accumulated history
- **D (Derivative):** `K_base` — rate of change

---

PID controllers are everywhere — thermostats, cruise control, robotics.

They're a **minimal sufficient structure** for stabilizing dynamic systems.

---

### Language modeling as control

- **Input:** sequence history (context)
- **Controller:** PID (K-operators)
- **Output:** next token prediction
- **Error signal:** prediction loss

---

This framing explains several things:

---

### Why a 1e-2 learning rate works

Transformers often destabilize above ~1e-4.

K-operators train stably at **1e-2**.

Why?

Because the dynamics are **constrained**.

During warmup, a high learning rate explores the gain space aggressively.
Cosine decay then lets it settle.

The control structure keeps it from diverging.

---

### Why it's parameter efficient

PID is **minimal structure**.

You don't need attention's full `O(n²)` pairwise comparisons.
You need:
- response to current signal
- accumulation of history
- sensitivity to change

K-operators implements exactly that.

---

### Why it generalizes across tasks

Both WikiText-2 and Shakespeare converge to similar gain configurations.

Different data. Same structure.

Because the underlying problem is the same:

**predicting sequences is stabilizing a dynamical system.**

## Connecting the Pieces

There are two systems here.

---

**URO (the companion):**

- Homeostatic drives create genuine needs
- A gap between *perceived* and *actual* state creates error
- That error modulates computation (homeostatic gating)

This is **predictive coding** — behavior driven by minimizing internal error.

---

**K-operators (the sequence model):**

- Temporal dynamics structured as a PID controller
- Prediction error drives learning
- Feedback stabilizes the system

This is **control theory** — behavior driven by minimizing output error.

---

Different language. Same pattern.

---

**Both are implementing the same principle:**
**error-driven adaptive control.**

The brain does this.

Predictive coding (Friston) is about minimizing prediction error.
Homeostatic regulation is control theory applied to internal state.

---

I set out to build better AI companions by borrowing ideas from biology.

Along the way, I built a sequence model that behaves like a controller.

The connection wasn't obvious at first.

It only clicked once I looked at what the system was actually doing.

## Why This Matters

The field keeps asking:

> "How does the brain compute?"

Backprop vs Hebbian. Dense vs sparse.

Mechanisms.

---

A better question might be:

> "What control problems does the brain solve?"

Prediction error minimization.
Homeostatic regulation.

Functions.

---

Once you frame it that way, a lot of things simplify.

You don't need to copy biology literally.
You need to capture the *function*.

Use backprop if it works.
Use learned kernels instead of attention if they achieve the same objective with less compute.

> If the function is right, the mechanism is negotiable.

---

**Results speak:**

- URO (~70 KB) produces grounded, need-driven language
- K-operators (~250k params) match ~10M parameter baselines

Orders of magnitude smaller. Same class of behavior.

---

The irony is hard to miss.

I set out to fix AI companions.

I ended up with a control-theoretic view of sequence modeling —
and the realization that engineering and neuroscience are often asking the same questions, just in different languages.

## What's Next

This is just the starting point.

Future posts will go deeper into the pieces that made this work:

- **K_base:** why it converges, and why it behaves like a derivative
- **Decay kernels:** multi-timescale integration in practice
- **ROSA integration:** completing the controller
- **Training dynamics:** why "beat it with a bat" works
- **URO details:** homeostatic control as predictive coding

---

The code will be on GitHub (links TBD).
The papers are on Zenodo (links TBD).

---

If you're working on embodied AI, efficient sequence models, or control-theoretic approaches to ML — I'd love to hear from you.

— *Aileen Koneko*
