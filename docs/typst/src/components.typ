#import "theme.typ": colors, fonts, sizes

#let profile-state = state("audience-profile", "all")

#let matches-profile(allowed, current) = {
  if current == "all" {
    true
  } else if type(allowed) == array {
    current in allowed
  } else {
    current == allowed
  }
}

#let only-for(allowed, body) = context {
  if matches-profile(allowed, profile-state.get()) {
    body
  }
}

#let only-exact(allowed, body) = context {
  let current = profile-state.get()
  let ok = if type(allowed) == array {
    current in allowed
  } else {
    current == allowed
  }
  if ok {
    body
  }
}

#let for-storekeeper(body) = only-for("storekeeper", body)
#let for-admin(body) = only-for("admin", body)
#let for-cleaner(body) = only-for("cleaner", body)

#let chapter-for(allowed, body) = context {
  if matches-profile(allowed, profile-state.get()) {
    pagebreak(weak: true)
    body
  }
}

#let mark(body) = {
  box(
    fill: colors.accent-soft,
    inset: (x: 0.25em),
    outset: (y: 0.14em),
    radius: 0pt,
    text(weight: "medium", fill: colors.ink, body),
  )
}

#let cmd(body) = {
  text(
    font: fonts.mono,
    size: sizes.mono,
    weight: "semibold",
    fill: colors.accent,
    body,
  )
}

#let arg(body) = {
  text(
    font: fonts.mono,
    size: sizes.mono,
    style: "italic",
    fill: colors.ink,
    body,
  )
}

#let filepath(body) = {
  box(
    fill: colors.paper-tint,
    stroke: 0.45pt + colors.rule,
    inset: (x: 0.28em),
    outset: (y: 0.15em),
    radius: 0pt,
    text(font: fonts.mono, size: sizes.mono, fill: colors.ink, body),
  )
}

#let key(body) = {
  box(
    fill: colors.paper-alt,
    inset: (x: 0.28em),
    outset: (y: 0.15em),
    radius: 0pt,
    text(font: fonts.mono, size: sizes.mono, weight: "semibold", fill: colors.ink, body),
  )
}

#let dtype(name) = {
  box(
    fill: colors.paper,
    stroke: 0.45pt + colors.rule,
    inset: (x: 0.28em),
    outset: (y: 0.14em),
    radius: 0pt,
    text(font: fonts.mono, size: 8.2pt, fill: colors.muted, name),
  )
}

#let definition(term: none, body) = {
  block(
    width: 100%,
    fill: colors.accent-soft,
    stroke: (
      left: 1.8pt + colors.accent,
      top: 0.45pt + colors.rule,
      right: 0.45pt + colors.rule,
      bottom: 0.45pt + colors.rule,
    ),
    radius: 0pt,
    inset: (x: 11pt, y: 9pt),
    above: 1em,
    below: 1em,
    breakable: true,
    {
      set par(justify: true)
      strong(text(fill: colors.ink)[
        Definicja#if term != none [ (#term)].
      ])
      [ ]
      body
    },
  )
}

#let note(title: [Uwaga], body) = {
  block(
    width: 100%,
    fill: colors.caution-bg,
    stroke: (
      top: 0.85pt + colors.caution,
      bottom: 0.85pt + colors.caution,
    ),
    radius: 0pt,
    inset: (x: 8pt, y: 8pt),
    above: 1em,
    below: 1em,
    breakable: true,
    {
      set par(justify: true)
      strong(text(size: 9pt, fill: colors.caution, tracking: 0.03em, upper(title) + ":"))
      [ ]
      body
    },
  )
}

#let warning(title: [Ostrzeżenie], body) = {
  block(
    width: 100%,
    fill: colors.warning-bg,
    stroke: (
      top: 1.5pt + colors.warning,
      bottom: 0.8pt + colors.warning,
    ),
    radius: 0pt,
    inset: (x: 8pt, y: 8pt),
    above: 1em,
    below: 1em,
    breakable: true,
    {
      set par(justify: true)
      strong(text(size: 9pt, fill: colors.warning, tracking: 0.03em, upper(title) + ":"))
      [ ]
      body
    },
  )
}

#let code-block(file: none, body) = {
  block(
    width: 100%,
    above: 1em,
    below: 1em,
    breakable: true,
    {
      if file != none {
        block(
          width: 100%,
          sticky: true,
          below: 3pt,
          text(size: sizes.small, fill: colors.muted)[
            Listing: #text(font: fonts.mono, fill: colors.ink, file)
          ],
        )
      }
      block(
        width: 100%,
        fill: colors.paper-tint,
        stroke: (
          top: 0.85pt + colors.rule-dark,
          bottom: 0.85pt + colors.rule-dark,
        ),
        radius: 0pt,
        inset: (x: 8pt, y: 8pt),
        {
          show raw.where(block: true): it => {
            if it.at("label", default: none) == <_raw-plain> {
              it
            } else {
              [#raw(it.text, block: true, lang: it.lang)<_raw-plain>]
            }
          }
          set text(font: fonts.mono, size: sizes.mono, fill: colors.ink)
          set par(justify: false, leading: 0.55em)
          body
        },
      )
    },
  )
}

#let config-block(file: none, body) = {
  block(
    width: 100%,
    fill: colors.paper,
    stroke: (
      left: 2pt + colors.accent,
      top: 0.5pt + colors.rule,
      right: 0.5pt + colors.rule,
      bottom: 0.5pt + colors.rule,
    ),
    radius: 0pt,
    above: 1em,
    below: 1em,
    breakable: true,
    {
      block(
        width: 100%,
        fill: colors.paper-alt,
        stroke: (bottom: 0.5pt + colors.rule),
        inset: (x: 9pt, y: 5pt),
        sticky: true,
        below: 0pt,
        grid(
          columns: (auto, 1fr),
          align: (left + horizon, right + horizon),
          text(size: 8pt, weight: "bold", fill: colors.accent, tracking: 0.04em)[KONFIGURACJA],
          if file != none {
            text(font: fonts.mono, size: 8.2pt, fill: colors.ink, file)
          },
        ),
      )
      block(
        width: 100%,
        inset: (x: 9pt, y: 8pt),
        {
          show raw.where(block: true): it => {
            if it.at("label", default: none) == <_raw-plain> {
              it
            } else {
              [#raw(it.text, block: true, lang: it.lang)<_raw-plain>]
            }
          }
          set text(font: fonts.mono, size: sizes.mono, fill: colors.ink)
          set par(justify: false, leading: 0.55em)
          body
        },
      )
    },
  )
}

#let command-block(label: none, body) = {
  block(
    width: 100%,
    above: 1em,
    below: 1em,
    breakable: true,
    {
      block(
        width: 100%,
        sticky: true,
        below: 3pt,
        text(size: sizes.small, weight: "semibold", fill: colors.muted)[
          Polecenie CLI#if label != none [: #label]
        ],
      )
      block(
        width: 100%,
        fill: colors.console-bg,
        stroke: 0.6pt + colors.console-rule,
        radius: 0pt,
        inset: (x: 10pt, y: 9pt),
        {
          show raw.where(block: true): it => {
            if it.at("label", default: none) == <_raw-plain> {
              it
            } else {
              [#raw(it.text, block: true, lang: none)<_raw-plain>]
            }
          }
          set raw(theme: none)
          set text(font: fonts.mono, size: sizes.mono, fill: colors.console-fg)
          set par(justify: false, leading: 0.55em)
          body
        },
      )
    },
  )
}

#let api-doc(name, ..args, returns: none, body) = {
  block(
    width: 100%,
    inset: (left: 9pt, y: 4pt),
    stroke: (left: 1.5pt + colors.rule-dark),
    above: 1em,
    below: 1em,
    breakable: true,
    {
      block(
        width: 100%,
        fill: colors.paper-tint,
        stroke: 0.5pt + colors.rule,
        radius: 0pt,
        inset: (x: 8pt, y: 5.5pt),
        sticky: true,
        below: 7pt,
        {
          set text(font: fonts.mono, size: sizes.mono)
          strong(text(fill: colors.ink, name))
          [(]
          args.pos().join(", ")
          [)]
          if returns != none {
            [ -> ]
            dtype(returns)
          }
        },
      )
      body
    },
  )
}

#let param(name, kind: none, default: none, required: false, body) = {
  block(
    width: 100%,
    above: 0.45em,
    below: 0.55em,
    breakable: true,
    {
      block(sticky: true, below: 3pt, {
        arg(name)
        if kind != none {
          h(0.5em)
          dtype(kind)
        }
        if required {
          h(0.5em)
          text(size: sizes.small, style: "italic", fill: colors.warning)[wymagany]
        } else if default != none {
          h(0.5em)
          text(size: sizes.small, fill: colors.muted)[domyślnie: ]
          raw(default)
        }
      })
      pad(left: 1.2em, body)
    },
  )
}

#let data-table(header, ..args) = {
  assert.eq(header.func(), table.header)
  let cols = header.children.len()
  table(
    columns: (auto,) * (cols - 1) + (1fr,),
    inset: (x: 7pt, y: 5.5pt),
    stroke: 0.5pt + colors.rule,
    fill: (_, y) => if y == 0 { colors.paper-alt } else { none },
    table.header(
      ..header.children.map(cell => {
        table.cell(text(size: 9pt, weight: "bold", fill: colors.ink, cell.body))
      }),
      table.hline(stroke: 1pt + colors.rule-dark),
    ),
    ..args,
  )
}

#let figure-placeholder(width: 85%, height: 4.5cm, label: [assets/image.png]) = {
  rect(
    width: width,
    height: height,
    fill: colors.paper-tint,
    stroke: (paint: colors.rule, thickness: 0.7pt, dash: "dashed"),
    radius: 0pt,
    align(center + horizon, {
      set par(justify: false)
      text(font: fonts.mono, size: 8.5pt, fill: colors.muted, label)
    }),
  )
}

#let figure-box(
  src,
  caption: none,
  width: 85%,
  frame: true,
  height: 4.5cm,
  placeholder: [assets/image.png],
) = {
  let visual = if src == none {
    figure-placeholder(width: width, height: height, label: placeholder)
  } else if type(src) == content {
    src
  } else {
    let path = if type(src) == str and src.starts-with("assets/") {
      "../" + src
    } else {
      src
    }
    if width == auto {
      image(path)
    } else {
      image(path, width: 100%)
    }
  }

  let body = if src == none {
    visual
  } else if frame {
    box(
      width: width,
      stroke: 0.5pt + colors.rule,
      radius: 0pt,
      clip: true,
      visual,
    )
  } else {
    box(width: width, visual)
  }

  figure(
    body,
    caption: caption,
    kind: image,
    supplement: [Rysunek],
    placement: none,
  )
}