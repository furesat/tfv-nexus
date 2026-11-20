#!/usr/bin/env python3
"""Shared checks for free-text evidence fields (STAR 1.0.1).

These catch obviously empty evidence: placeholder filler (lorem ipsum, TODO, TBD,
xxx, asdf, "test test"), and one answer pasted into many fields. They do not judge
quality and cannot prove that honest-looking text is true. A determined author can
still write plausible fiction; that limit is stated in every gate result.
"""
import re
import unicodedata

PLACEHOLDER = re.compile(
    r"\b(?:lorem|ipsum|dolor sit|sit amet|consectetur|adipiscing|"
    r"todo|tbd|tbc|fixme|placeholder|dummy text|sample text|blah|asdf|qwerty|"
    r"xxx+|yyy+|zzz+|foo ?bar|test test|metin metin|text text|platzhalter|"
    r"to be (?:written|decided|filled)|fill (?:me|this) in|"
    r"doldurulacak|ausfüllen|wird ergänzt)\b",
    re.IGNORECASE,
)
STOP = frozenset("""
a an and are as at be by for from has have in into is it its of on or our so that the their this to was were with without
we you your not no very more most also only one two three which who what when where how why than then there these those
der die das und ist im in mit von zu den dem ein eine einer auf für nicht sich als auch bei
ve bir bu da de ile için çok daha olan gibi ama veya mi
""".split())


def norm(value):
    s = unicodedata.normalize("NFKC", str(value)).casefold()
    return re.sub(r"\s+", " ", re.sub(r"[^\w\s]", " ", s)).strip()


def content_tokens(value):
    return [t for t in re.findall(r"\w+", norm(value)) if len(t) >= 3 and t not in STOP and not t.isdigit()]


def is_placeholder(value):
    """True for filler text or a string with almost no distinct words."""
    if not isinstance(value, str):
        return False
    if PLACEHOLDER.search(value):
        return True
    tokens = content_tokens(value)
    return len(tokens) >= 4 and len(set(tokens)) <= 2


def placeholder_fields(fields):
    """fields: {name: text}. Return names whose text is filler."""
    return sorted(name for name, text in fields.items() if is_placeholder(text))


def duplicate_groups(fields, minimum=12):
    """Return lists of field names that share the same normalised answer.

    Short answers (< minimum chars) are ignored: two fields may both say "none".
    """
    seen = {}
    for name, text in fields.items():
        if isinstance(text, str) and len(text.strip()) >= minimum:
            seen.setdefault(norm(text), []).append(name)
    return [sorted(names) for names in seen.values() if len(names) > 1]


def flatten(obj, prefix=""):
    """Flatten nested dict string leaves into {dotted.name: text}."""
    out = {}
    if isinstance(obj, dict):
        for key, value in obj.items():
            out.update(flatten(value, f"{prefix}.{key}" if prefix else str(key)))
    elif isinstance(obj, str):
        out[prefix] = obj
    return out


def evidence_text_errors(fields, label, max_duplicates=1):
    """Standard error list for an evidence register.

    max_duplicates: how many fields may share one answer (1 = none may repeat).
    """
    errors = [f"{label}.{name}: placeholder or filler text is not evidence" for name in placeholder_fields(fields)]
    for group in duplicate_groups(fields):
        if len(group) > max_duplicates:
            errors.append(f"{label}: the same answer is pasted into {len(group)} fields ({', '.join(group[:4])}{'…' if len(group) > 4 else ''}); write each observation separately")
    return errors


def containment(text, source):
    """Share of the distinct content words of `text` that also occur in `source` (0..1)."""
    words = set(content_tokens(text))
    if not words:
        return 0.0
    return round(len(words & set(content_tokens(source))) / len(words), 3)


def shared_run(text, source, n=5):
    """True when text and source share a verbatim run of at least n words."""
    a, b = norm(text).split(), norm(source).split()
    grams = {tuple(b[i:i + n]) for i in range(len(b) - n + 1)}
    return any(tuple(a[i:i + n]) in grams for i in range(len(a) - n + 1))
