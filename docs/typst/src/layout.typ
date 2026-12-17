#import "theme.typ": colors, fonts, sizes
#import "components.typ": data-table, profile-state

#let months-pl = (
  "stycznia",
  "lutego",
  "marca",
  "kwietnia",
  "maja",
  "czerwca",
  "lipca",
  "sierpnia",
  "września",
  "października",
  "listopada",
  "grudnia",
)

#let format-date-pl(d) = {
  if type(d) == datetime {
    str(d.day()) + " " + months-pl.at(d.month() - 1) + " " + str(d.year())
  } else {
    d
  }
}

#let role-meta = (
  all: (
    name: "Wydanie pełne",
    code: "PEŁNA",
  ),
  storekeeper: (
    name: "Wersja dla Magazyniera",
    code: "STOREKEEPER",
  ),
  admin: (
    name: "Wersja dla Administratora",
    code: "ADMIN",
  ),
  cleaner: (
    name: "Wersja dla Sprzątacza",
    code: "CLEANER",
  ),
)

#let resolve-logo(item, fallback-label, width: auto, height: auto) = {
  if item == none {
    rect(
      width: if width != auto { width } else { 4.2cm },
      height: if height != auto { height } else { 1.3cm },
      fill: colors.paper-tint,
      stroke: (paint: colors.rule, thickness: 0.7pt, dash: "dashed"),
      radius: 0pt,
      align(center + horizon, text(font: fonts.mono, size: 8.5pt, fill: colors.muted, fallback-label)),
    )
  } else if type(item) == content {
    item
  } else {
    let path = if type(item) == str and item.starts-with("assets/") {
      "../" + item
    } else {
      item
    }
    if width != auto and height != auto {
      image(path, width: width, height: height, fit: "contain")
    } else if width != auto {
      image(path, width: width)
    } else if height != auto {
      image(path, height: height)
    } else {
      image(path)
    }
  }
}

#let edition-seal(profile, version) = {
  let meta = role-meta.at(profile, default: role-meta.all)
  let code-size = if meta.code.len() > 8 {
    8.5pt
  } else if meta.code.len() > 5 {
    11pt
  } else {
    14pt
  }
  circle(
    radius: 1.55cm,
    fill: colors.seal-bg,
    stroke: none,
    align(center + horizon, {
      set par(justify: false, leading: 0.3em)
      block(below: 0.3em, text(size: 15pt, weight: "bold", fill: colors.paper, tracking: 0.06em)[Built with])
      block(below: 0.3em, text(size: 30pt, weight: "bold", fill: colors.paper, tracking: 0.06em)[PHP])
    }),
  )
}

#let current-chapter-title() = {
  let page-num = here().page()
  let all-l1 = query(heading.where(level: 1))
  let on-page = all-l1.filter(h => h.location().page() == page-num)
  if on-page.len() > 0 {
    on-page.last().body
  } else {
    let before = all-l1.filter(h => h.location().page() < page-num)
    if before.len() > 0 {
      before.last().body
    }
  }
}

#let chapter(body) = {
  pagebreak(weak: true)
  body
}

#let manual(
  title: [ISE],
  subtitle: [Dokumentacja aplikacji],
  project-logo: none,
  publisher-left: none,
  publisher-right: none,
  authors: ("Fabian Okrój",),
  date: datetime.today(),
  version: "2026.4.1",
  php-version: "8.3+",
  profile: auto,
  show-seal: true,
  image-sources: (),
  reset-page-counter: false,
) = doc => {
  let active-profile = if profile == auto {
    sys.inputs.at("profile", default: "all")
  } else {
    profile
  }
  assert(
    active-profile in ("all", "storekeeper", "admin", "cleaner"),
    message: "unknown audience profile: " + repr(active-profile),
  )
  let profile-info = role-meta.at(active-profile)

  let author-list = if type(authors) == array {
    authors
  } else {
    (authors,)
  }
  let string-authors = author-list.filter(a => type(a) == str)

  set document(
    title: title,
    ..if string-authors.len() > 0 { (author: string-authors) },
  )

  set text(
    font: fonts.body,
    size: sizes.body,
    fill: colors.ink,
    lang: "pl",
    region: "PL",
  )

  set par(
    justify: true,
    leading: 0.6em,
    spacing: 0.85em,
  )

  show raw: set text(font: fonts.mono, size: sizes.mono)
  show raw.where(block: false): it => {
    box(
      fill: colors.paper-tint,
      stroke: 0.4pt + colors.rule,
      inset: (x: 0.25em),
      outset: (y: 0.14em),
      radius: 0pt,
      it,
    )
  }
  show raw.where(block: true): it => {
    if it.at("label", default: none) == <_raw-plain> {
      return it
    }
    block(
      width: 100%,
      fill: colors.paper-tint,
      stroke: (top: 0.75pt + colors.rule-dark, bottom: 0.75pt + colors.rule-dark),
      radius: 0pt,
      inset: (x: 8pt, y: 8pt),
      {
        set par(justify: false, leading: 0.55em)
        it
      },
    )
  }

  show link: it => text(fill: colors.accent, underline(offset: 2pt, it))
  show table: set par(justify: false)

  set figure(gap: 0.7em)
  show figure: set align(center)
  show figure: set block(breakable: false)
  show figure.where(kind: image): set figure(supplement: [Rysunek])
  show figure.where(kind: table): set figure(supplement: [Tabela])

  show figure.caption: it => {
    if it.kind == image {
      let ch-nums = counter(heading).get()
      let ch = if ch-nums.len() > 0 { ch-nums.first() } else { 0 }
      let fig-nums = it.counter.get()
      let num = if fig-nums.len() > 0 { fig-nums.first() } else { 1 }
      let full-num = if ch > 0 { [#ch.#num] } else { [#num] }
      set text(size: 9pt, fill: colors.muted)
      set par(justify: false)
      block(above: 0.35em, {
        strong(text(fill: colors.ink)[#it.supplement #full-num: ])
        it.body
      })
    } else {
      it
    }
  }

  show ref: it => {
    let el = it.element
    if el != none and el.func() == figure and el.kind == image {
      let loc = el.location()
      let ch-nums = counter(heading).at(loc)
      let ch = if ch-nums.len() > 0 { ch-nums.first() } else { 0 }
      let fig-nums = counter(figure.where(kind: image)).at(loc)
      let num = if fig-nums.len() > 0 { fig-nums.first() } else { 1 }
      let supp = if it.supplement != auto {
        it.supplement
      } else if el.has("supplement") and el.supplement != auto {
        el.supplement
      } else {
        [Rysunek]
      }
      let full-num = if ch > 0 { [#ch.#num] } else { [#num] }
      link(loc, [#supp #full-num])
    } else {
      it
    }
  }

  profile-state.update(active-profile)

  let resolved-project-logo = resolve-logo(
    project-logo,
    [docs/typst/assets/logo-projektu.svg],
    width: 10.5cm,
    height: 8.5cm,
  )
  let resolved-pub-left = resolve-logo(
    publisher-left,
    [docs/typst/assets/panambulans.svg],
    width: 4.2cm,
    height: 1.3cm,
  )
  let resolved-pub-right = resolve-logo(
    publisher-right,
    [docs/typst/assets/mncpoland.svg],
    width: 4.2cm,
    height: 1.3cm,
  )

  page(
    paper: "a4",
    margin: (x: 2.3cm, y: 2cm),
    numbering: none,
    header: none,
    footer: none,
    {
      align(center, text(size: 15pt, weight: "bold", fill: colors.ink, author-list.join(", ")))
      v(1fr)
      align(center, resolved-project-logo)
      v(1.4cm)
      grid(
        columns: if show-seal { (1fr, auto) } else { (1fr,) },
        column-gutter: 1cm,
        align: (left + horizon, right + horizon),
        {
          set par(justify: false, leading: 0.92em)
          text(
            size: sizes.title,
            weight: "bold",
            fill: colors.black,
            tracking: 0.01em,
            upper(title),
          )
        },
        ..if show-seal { (edition-seal(active-profile, version),) },
      )
      v(0.55cm)
      align(left, {
        set par(justify: false, leading: 1.25em)
        text(
          size: sizes.subtitle,
          weight: "medium",
          fill: colors.accent,
          subtitle,
        )
        if active-profile != "all" {
          linebreak()
          text(size: 10.5pt, weight: "regular", fill: colors.muted, profile-info.name)
        }
      })
      v(1.2fr)
      grid(
        columns: (1fr, 1fr),
        align: (left + bottom, right + bottom),
        resolved-pub-left,
        resolved-pub-right,
      )
    },
  )

  page(
    paper: "a4",
    margin: (x: 2.4cm, y: 2.4cm),
    numbering: none,
    header: none,
    footer: none,
    {
      block(below: 0.9em, sticky: true, {
        text(size: 15pt, weight: "bold", fill: colors.black)[Informacje o dokumencie]
        v(0.3em)
        line(length: 100%, stroke: 0.9pt + colors.rule-dark)
      })

      data-table(
        table.header[Atrybut][Wartość],
        [Projekt], [#title],
        [Wersja dokumentacji], [#version],
        [Odbiorca], [#profile-info.name],
        [Środowisko PHP], [#php-version],
        [Autor dokumentacji], [#author-list.join(", ")],
        [Data sporządzenia], [#format-date-pl(date)],
      )

      v(1.8em)

      block(below: 0.8em, sticky: true, {
        text(size: 13pt, weight: "bold", fill: colors.black)[Źródła obrazów]
        v(0.3em)
        line(length: 100%, stroke: 0.7pt + colors.rule-dark)
      })

      if image-sources.len() > 0 {
        data-table(
          table.header[Element][Źródło],
          ..image-sources
            .map(entry => (
              text(weight: "semibold", entry.at(0)),
              entry.at(1),
            ))
            .flatten(),
        )
      } else {
        text(fill: colors.muted)[Wszystkie ilustracje pochodzą z zasobów własnych.]
      }

      v(1fr)
      text(size: sizes.small, fill: colors.muted)[
        Skład wykonano w formacie Typst #sys.version przy użyciu fontów #fonts.body i #fonts.mono.
      ]
    },
  )

  set page(
    paper: "a4",
    margin: (top: 2.4cm, bottom: 2.4cm, x: 2.4cm),
    numbering: "1",
    header: none,
    footer: context {
      let current-chapter = current-chapter-title()
      align(right, text(size: sizes.small, fill: colors.muted, {
        if current-chapter != none {
          current-chapter
          h(0.75em)
          text(fill: colors.rule, "|")
          h(0.75em)
        }
        strong(text(fill: colors.ink, counter(page).display()))
      }))
    },
  )

  if reset-page-counter {
    counter(page).update(1)
  }

  set heading(numbering: "1.1.1")

  show heading: it => {
    if it.level == 1 and it.numbering != none {
      counter(figure.where(kind: image)).update(0)
    }
    if it.level == 1 {
      block(
        width: 100%,
        sticky: true,
        below: 1.1em,
        {
          if it.numbering != none {
            block(
              below: 0.3em,
              text(
                size: sizes.small,
                weight: "bold",
                fill: colors.accent,
                tracking: 0.06em,
                [ROZDZIAŁ #counter(heading).display()],
              ),
            )
          }
          block(
            below: 0.45em,
            text(size: sizes.h1, weight: "bold", fill: colors.black, it.body),
          )
          line(length: 100%, stroke: 1pt + colors.rule-dark)
        },
      )
    } else if it.level == 2 {
      block(
        width: 100%,
        sticky: true,
        above: 1.4em,
        below: 0.6em,
        text(size: sizes.h2, weight: "semibold", fill: colors.ink, {
          if it.numbering != none {
            text(fill: colors.accent, counter(heading).display())
            h(0.45em)
          }
          it.body
        }),
      )
    } else {
      block(
        width: 100%,
        sticky: true,
        above: 1.1em,
        below: 0.45em,
        text(size: sizes.h3, weight: "semibold", fill: colors.ink, {
          if it.numbering != none {
            text(fill: colors.muted, counter(heading).display())
            h(0.4em)
          }
          it.body
        }),
      )
    }
  }

  heading(level: 1, numbering: none, outlined: false)[Spis treści]

  {
    show outline.entry.where(level: 1): set outline.entry(fill: none)
    show outline.entry.where(level: 1): set block(above: 0.9em, below: 0.3em)
    show outline.entry.where(level: 1): set text(
      weight: "bold",
      size: 10.2pt,
      fill: colors.ink,
    )
    show outline.entry.where(level: 2): set text(
      size: 9.6pt,
      fill: colors.ink,
    )
    show outline.entry.where(level: 3): set text(
      size: 9pt,
      fill: colors.muted,
    )
    outline(
      title: none,
      depth: 3,
      indent: auto,
    )
  }

  doc
}