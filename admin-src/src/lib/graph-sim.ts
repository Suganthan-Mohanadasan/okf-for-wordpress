// The internal-link force graph, ported from the legacy inline script
// (okf-graph.php) so it can render inside the Readiness SPA's Graph tab.
// Same physics, same interactions (drag, pan, wheel-zoom, hover highlight);
// the zoom buttons are driven through the returned API instead of DOM ids,
// and destroy() removes the window listeners when the tab unmounts.

export type GraphNode = { id: string; title?: string; type?: string; url?: string }
export type GraphEdge = { source: string; target: string }
export type GraphPayload = { nodes: GraphNode[]; edges: GraphEdge[] }

export type GraphHandle = { zoomIn(): void; zoomOut(): void; reset(): void; destroy(): void }

type SimNode = {
  id: string
  title: string
  type: string
  url: string
  x: number
  y: number
  vx: number
  vy: number
  deg: number
  fixed: boolean
  moved: boolean
  g?: SVGGElement
  c?: SVGCircleElement
  t?: SVGTextElement
}

export function initLinkGraph(svg: SVGSVGElement, data: GraphPayload): GraphHandle {
  const NS = "http://www.w3.org/2000/svg"
  const rect = svg.getBoundingClientRect()
  const W = Math.max(320, Math.round(rect.width)) || 900
  const H = 460
  svg.setAttribute("viewBox", `0 0 ${W} ${H}`)

  const showLabels = data.nodes.length <= 40
  const nodes: SimNode[] = data.nodes.map((n, i) => {
    const ang = (i / data.nodes.length) * Math.PI * 2
    return {
      id: n.id,
      title: n.title || n.id,
      type: n.type || "",
      url: n.url || "",
      x: W / 2 + Math.cos(ang) * 150,
      y: H / 2 + Math.sin(ang) * 130,
      vx: 0,
      vy: 0,
      deg: 0,
      fixed: false,
      moved: false,
    }
  })
  const byId: Record<string, SimNode> = {}
  nodes.forEach((n) => {
    byId[n.id] = n
  })
  const edges = (data.edges || []).filter((e) => byId[e.source] && byId[e.target] && e.source !== e.target)
  edges.forEach((e) => {
    byId[e.source].deg++
    byId[e.target].deg++
  })

  const radius = (n: SimNode) => 6 + Math.min(10, n.deg * 1.7)

  function tick() {
    for (let i = 0; i < nodes.length; i++) {
      const a = nodes[i]
      for (let j = i + 1; j < nodes.length; j++) {
        const b = nodes[j]
        const dx = a.x - b.x
        const dy = a.y - b.y
        const d2 = dx * dx + dy * dy || 0.01
        const d = Math.sqrt(d2)
        const f = 2600 / d2
        const fx = (f * dx) / d
        const fy = (f * dy) / d
        a.vx += fx
        a.vy += fy
        b.vx -= fx
        b.vy -= fy
      }
      a.vx += (W / 2 - a.x) * 0.012
      a.vy += (H / 2 - a.y) * 0.012
    }
    for (let i = 0; i < edges.length; i++) {
      const a = byId[edges[i].source]
      const b = byId[edges[i].target]
      const dx = b.x - a.x
      const dy = b.y - a.y
      const d = Math.sqrt(dx * dx + dy * dy) || 0.01
      const f = (d - 100) * 0.02
      const fx = (f * dx) / d
      const fy = (f * dy) / d
      a.vx += fx
      a.vy += fy
      b.vx -= fx
      b.vy -= fy
    }
    for (let i = 0; i < nodes.length; i++) {
      const a = nodes[i]
      if (a.fixed) {
        a.vx = 0
        a.vy = 0
        continue
      }
      a.vx *= 0.86
      a.vy *= 0.86
      a.x += Math.max(-12, Math.min(12, a.vx))
      a.y += Math.max(-12, Math.min(12, a.vy))
    }
  }

  const defs = document.createElementNS(NS, "defs")
  const marker = document.createElementNS(NS, "marker")
  marker.setAttribute("id", "botsbrief-arrow")
  marker.setAttribute("viewBox", "0 0 10 10")
  marker.setAttribute("refX", "9")
  marker.setAttribute("refY", "5")
  marker.setAttribute("markerWidth", "6")
  marker.setAttribute("markerHeight", "6")
  marker.setAttribute("orient", "auto-start-reverse")
  const mpath = document.createElementNS(NS, "path")
  mpath.setAttribute("d", "M0 0L10 5L0 10z")
  mpath.setAttribute("fill", "#5870c4")
  marker.appendChild(mpath)
  defs.appendChild(marker)
  svg.appendChild(defs)

  const view = document.createElementNS(NS, "g")
  svg.appendChild(view)
  const gE = document.createElementNS(NS, "g")
  const gN = document.createElementNS(NS, "g")
  view.appendChild(gE)
  view.appendChild(gN)

  let tx = 0
  let ty = 0
  let sc = 1
  const applyView = () => view.setAttribute("transform", `translate(${tx},${ty}) scale(${sc})`)
  function fitView() {
    if (!nodes.length) return
    let minX = Infinity
    let minY = Infinity
    let maxX = -Infinity
    let maxY = -Infinity
    nodes.forEach((n) => {
      const r = radius(n) + 22
      if (n.x - r < minX) minX = n.x - r
      if (n.y - r < minY) minY = n.y - r
      if (n.x + r > maxX) maxX = n.x + r
      if (n.y + r > maxY) maxY = n.y + r
    })
    const bw = Math.max(1, maxX - minX)
    const bh = Math.max(1, maxY - minY)
    const pad = 36
    sc = Math.max(0.2, Math.min(2.2, Math.min((W - pad * 2) / bw, (H - pad * 2) / bh)))
    tx = (W - bw * sc) / 2 - minX * sc
    ty = (H - bh * sc) / 2 - minY * sc
    applyView()
  }

  const edgeEls = edges.map(() => {
    const ln = document.createElementNS(NS, "line")
    ln.setAttribute("stroke", "rgba(130,175,230,0.28)")
    ln.setAttribute("stroke-width", "1.3")
    ln.setAttribute("marker-end", "url(#botsbrief-arrow)")
    gE.appendChild(ln)
    return ln
  })

  function highlight(node: SimNode) {
    const on: Record<string, boolean> = { [node.id]: true }
    edges.forEach((e, i) => {
      const hit = e.source === node.id || e.target === node.id
      edgeEls[i].setAttribute("stroke", hit ? "rgba(146,190,240,0.95)" : "rgba(130,175,230,0.07)")
      if (hit) {
        on[e.source] = true
        on[e.target] = true
      }
    })
    nodes.forEach((m) => {
      m.g!.setAttribute("opacity", on[m.id] ? "1" : "0.22")
      if (!showLabels) m.t!.setAttribute("opacity", on[m.id] ? "1" : "0")
    })
  }
  function clearHi() {
    edgeEls.forEach((el) => el.setAttribute("stroke", "rgba(130,175,230,0.28)"))
    nodes.forEach((m) => {
      m.g!.setAttribute("opacity", "1")
      if (!showLabels) m.t!.setAttribute("opacity", "0")
    })
  }

  nodes.forEach((n) => {
    const g = document.createElementNS(NS, "g") as SVGGElement
    g.setAttribute("cursor", n.url ? "pointer" : "grab")
    const c = document.createElementNS(NS, "circle") as SVGCircleElement
    c.setAttribute("r", String(radius(n)))
    c.setAttribute("fill", n.type === "Page" ? "#9db0f5" : "#5b7bff")
    c.setAttribute("stroke", "#101935")
    c.setAttribute("stroke-width", "1.5")
    const t = document.createElementNS(NS, "text") as SVGTextElement
    t.textContent = n.title.length > 26 ? n.title.slice(0, 24) + "…" : n.title
    t.setAttribute("fill", "#cfd8f0")
    t.setAttribute("font-size", "11")
    t.setAttribute("text-anchor", "middle")
    t.setAttribute("font-family", "ui-monospace,Menlo,Consolas,monospace")
    t.setAttribute("pointer-events", "none")
    t.setAttribute("opacity", showLabels ? "1" : "0")
    g.appendChild(c)
    g.appendChild(t)
    g.addEventListener("mouseenter", () => highlight(n))
    g.addEventListener("mouseleave", clearHi)
    if (n.url) {
      g.addEventListener("click", () => {
        if (n.moved) {
          n.moved = false
          return
        }
        window.open(n.url, "_blank", "noopener")
      })
    }
    gN.appendChild(g)
    n.g = g
    n.c = c
    n.t = t
  })

  function paint() {
    for (let i = 0; i < edges.length; i++) {
      const a = byId[edges[i].source]
      const b = byId[edges[i].target]
      const dx = b.x - a.x
      const dy = b.y - a.y
      const d = Math.sqrt(dx * dx + dy * dy) || 1
      const rb = radius(b) + 3
      edgeEls[i].setAttribute("x1", String(a.x))
      edgeEls[i].setAttribute("y1", String(a.y))
      edgeEls[i].setAttribute("x2", String(b.x - (dx / d) * rb))
      edgeEls[i].setAttribute("y2", String(b.y - (dy / d) * rb))
    }
    nodes.forEach((n) => {
      n.c!.setAttribute("cx", String(n.x))
      n.c!.setAttribute("cy", String(n.y))
      n.t!.setAttribute("x", String(n.x))
      n.t!.setAttribute("y", String(n.y - radius(n) - 5))
    })
  }

  function pt(el: SVGGraphicsElement, ev: MouseEvent) {
    const m = el.getScreenCTM()
    if (!m) return { x: ev.clientX, y: ev.clientY }
    const inv = m.inverse()
    return { x: inv.a * ev.clientX + inv.c * ev.clientY + inv.e, y: inv.b * ev.clientX + inv.d * ev.clientY + inv.f }
  }

  let drag: SimNode | null = null
  let pan: { x: number; y: number; tx: number; ty: number } | null = null

  const onDown = (ev: MouseEvent) => {
    const p = pt(view, ev)
    let best = 900
    let hit: SimNode | null = null
    nodes.forEach((n) => {
      const dx = n.x - p.x
      const dy = n.y - p.y
      const dd = dx * dx + dy * dy
      if (dd < best) {
        best = dd
        hit = n
      }
    })
    if (hit) {
      drag = hit
      ;(hit as SimNode).fixed = true
      ;(hit as SimNode).moved = false
    } else {
      const r = pt(svg, ev)
      pan = { x: r.x, y: r.y, tx, ty }
      svg.style.cursor = "grabbing"
    }
  }
  const onMove = (ev: MouseEvent) => {
    if (drag) {
      const p = pt(view, ev)
      drag.x = p.x
      drag.y = p.y
      drag.moved = true
      tick()
      drag.x = p.x
      drag.y = p.y
      paint()
    } else if (pan) {
      const r = pt(svg, ev)
      tx = pan.tx + (r.x - pan.x)
      ty = pan.ty + (r.y - pan.y)
      applyView()
    }
  }
  const onUp = () => {
    if (drag) {
      drag.fixed = false
      drag = null
      reheat()
    }
    if (pan) {
      pan = null
      svg.style.cursor = ""
    }
  }
  const onWheel = (ev: WheelEvent) => {
    ev.preventDefault()
    const r = pt(svg, ev)
    const lx = (r.x - tx) / sc
    const ly = (r.y - ty) / sc
    sc = Math.max(0.2, Math.min(4, sc * (ev.deltaY < 0 ? 1.12 : 1 / 1.12)))
    tx = r.x - lx * sc
    ty = r.y - ly * sc
    applyView()
  }

  svg.addEventListener("mousedown", onDown)
  window.addEventListener("mousemove", onMove)
  window.addEventListener("mouseup", onUp)
  svg.addEventListener("wheel", onWheel, { passive: false })

  function zoomBy(f: number) {
    const cx = W / 2
    const cy = H / 2
    const lx = (cx - tx) / sc
    const ly = (cy - ty) / sc
    sc = Math.max(0.2, Math.min(4, sc * f))
    tx = cx - lx * sc
    ty = cy - ly * sc
    applyView()
  }

  function reheat() {
    let f = 0
    const r = () => {
      tick()
      paint()
      if (f++ < 60) requestAnimationFrame(r)
    }
    r()
  }

  for (let k = 0; k < 350; k++) tick()
  paint()
  fitView()

  return {
    zoomIn: () => zoomBy(1.25),
    zoomOut: () => zoomBy(1 / 1.25),
    reset: () => fitView(),
    destroy: () => {
      svg.removeEventListener("mousedown", onDown)
      window.removeEventListener("mousemove", onMove)
      window.removeEventListener("mouseup", onUp)
      svg.removeEventListener("wheel", onWheel)
      svg.innerHTML = ""
    },
  }
}
