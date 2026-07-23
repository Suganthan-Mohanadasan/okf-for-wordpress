/**
 * BotsBrief block-editor sidebar: the per-post AI readiness grade, shown as you
 * write (the Yoast pattern). Uses WordPress's own editor globals (wp.element,
 * wp.editor, wp.components, wp.data, wp.apiFetch), so it needs no build step.
 * Grades the live editor content over botsbrief/v1/grade-post (content-scope,
 * no self-fetch); crawler-access checks run in the site scan after publish.
 * Layout follows the Design System's editor sidebar: score ring, grade chip,
 * Good/Look/Fix counts, then checks grouped Fix first / Worth a look / Passing.
 */
(function (wp) {
  if (!wp || !wp.plugins || !wp.element) {
    return;
  }
  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var useCallback = wp.element.useCallback;
  var registerPlugin = wp.plugins.registerPlugin;
  var ed = wp.editor || wp.editPost || {};
  var PluginSidebar = ed.PluginSidebar;
  var PluginSidebarMoreMenuItem = ed.PluginSidebarMoreMenuItem;
  var Button = wp.components.Button;
  var Spinner = wp.components.Spinner;
  var apiFetch = wp.apiFetch;
  var select = wp.data.select;
  if (!PluginSidebar) {
    return;
  }

  var INK = "#101935";
  var MUTED = "#5a6478";
  var TRACK = "#edeff4";
  var STATUS = {
    pass: { label: "Good", fg: "#15924a", bg: "#e5f4ec" },
    warn: { label: "Look", fg: "#c8841a", bg: "#fbf1dd" },
    fail: { label: "Fix", fg: "#d23b2e", bg: "#fbe9e7" },
    na: { label: "N/A", fg: "#5a6478", bg: "#eff1f5" }
  };
  var GROUPS = [
    { status: "fail", title: "Fix first" },
    { status: "warn", title: "Worth a look" },
    { status: "pass", title: "Passing" }
  ];
  var BLURB = {
    A: "Excellent. AI agents can read this cleanly.",
    B: "Solid. A couple of small things would push this to an A.",
    C: "Readable, but leaving value on the table.",
    D: "Hard for AI agents to read. Worth attention.",
    F: "AI agents struggle to read this page."
  };

  function band(s) {
    if (s === null || s === undefined) return MUTED;
    if (s >= 75) return "#15924a";
    if (s >= 60) return "#c8841a";
    return "#d23b2e";
  }

  function icon() {
    return el(
      "svg",
      { width: 20, height: 20, viewBox: "0 0 32 32", fill: "none", "aria-hidden": true },
      el("g", { stroke: "#2b50e2", strokeWidth: 1.8 },
        el("line", { x1: 16, y1: 16, x2: 7, y2: 7 }),
        el("line", { x1: 16, y1: 16, x2: 25, y2: 7 }),
        el("line", { x1: 16, y1: 16, x2: 7, y2: 25 }),
        el("line", { x1: 16, y1: 16, x2: 25, y2: 25 })
      ),
      el("g", { fill: "#2b50e2" },
        el("circle", { cx: 7, cy: 7, r: 3 }),
        el("circle", { cx: 25, cy: 7, r: 3 }),
        el("circle", { cx: 7, cy: 25, r: 3 }),
        el("circle", { cx: 25, cy: 25, r: 3 }),
        el("circle", { cx: 16, cy: 16, r: 4 })
      )
    );
  }

  /** The score ring: a 62px donut in the band colour with the score centred. */
  function ring(score) {
    var C = 2 * Math.PI * 26;
    var frac = score === null || score === undefined ? 0 : Math.max(0, Math.min(1, score / 100));
    return el(
      "div",
      { style: { position: "relative", width: 62, height: 62, flexShrink: 0 } },
      el(
        "svg",
        { width: 62, height: 62, viewBox: "0 0 62 62" },
        el("circle", { cx: 31, cy: 31, r: 26, fill: "none", stroke: TRACK, strokeWidth: 6 }),
        el("circle", {
          cx: 31, cy: 31, r: 26, fill: "none",
          stroke: band(score), strokeWidth: 6, strokeLinecap: "round",
          strokeDasharray: C, strokeDashoffset: C * (1 - frac),
          transform: "rotate(-90 31 31)"
        })
      ),
      el(
        "div",
        { style: { position: "absolute", inset: 0, display: "flex", alignItems: "center", justifyContent: "center", fontSize: 18, fontWeight: 600, color: INK } },
        score === null || score === undefined ? "?" : score
      )
    );
  }

  function chip(text, fg, bg, key) {
    return el(
      "span",
      { key: key || text, style: { fontSize: 11, fontWeight: 600, color: fg, background: bg, padding: "3px 10px", borderRadius: 999 } },
      text
    );
  }

  function flatChecks(g) {
    var out = [];
    (g.categories || []).forEach(function (cat) {
      if (cat.pending) return;
      (cat.checks || []).forEach(function (ch) {
        out.push(ch);
      });
    });
    return out;
  }

  function checkRow(ch, compact) {
    var s = STATUS[ch.status] || STATUS.na;
    return el(
      "div",
      { key: ch.id, style: { display: "flex", gap: 8, alignItems: "flex-start", margin: "7px 0" } },
      el("span", { style: { flex: "0 0 7px", width: 7, height: 7, borderRadius: 7, marginTop: 5, background: s.fg } }),
      el(
        "div",
        { style: { minWidth: 0 } },
        el("div", { style: { fontSize: 12.5, fontWeight: 600, color: INK, lineHeight: 1.4 } }, ch.label),
        !compact && ch.detail
          ? el("p", { style: { fontSize: 11.5, color: MUTED, margin: "2px 0 0", lineHeight: 1.5 } }, ch.detail)
          : null
      )
    );
  }

  function report(g) {
    var checks = flatChecks(g);
    var counts = { pass: 0, warn: 0, fail: 0 };
    checks.forEach(function (ch) {
      if (counts[ch.status] !== undefined) counts[ch.status]++;
    });
    var letter = g.letter || "?";

    return el(
      "div",
      null,
      // score ring + grade
      el(
        "div",
        { style: { display: "flex", gap: 12, alignItems: "center", marginBottom: 10 } },
        ring(g.score),
        el(
          "div",
          null,
          el(
            "div",
            { style: { display: "flex", gap: 6, alignItems: "center" } },
            el("span", { style: { fontSize: 15, fontWeight: 600, color: band(g.score) } }, "Grade " + letter),
            counts.fail === 0 && counts.warn === 0 && checks.length
              ? chip(STATUS.pass.label, STATUS.pass.fg, STATUS.pass.bg)
              : null
          ),
          el("p", { style: { fontSize: 11.5, color: MUTED, margin: "3px 0 0", lineHeight: 1.5 } }, BLURB[letter] || "Live content grade.")
        )
      ),
      // summary chips
      el(
        "div",
        { style: { display: "flex", gap: 6, flexWrap: "wrap", margin: "0 0 12px" } },
        chip(counts.pass + " Good", STATUS.pass.fg, STATUS.pass.bg, "good"),
        chip(counts.warn + " Look", STATUS.warn.fg, STATUS.warn.bg, "look"),
        chip(counts.fail + " Fix", STATUS.fail.fg, STATUS.fail.bg, "fix")
      ),
      // grouped checks, worst first
      GROUPS.map(function (grp) {
        var rows = checks.filter(function (ch) { return ch.status === grp.status; });
        if (!rows.length) return null;
        return el(
          "div",
          { key: grp.status, style: { margin: "0 0 12px" } },
          el(
            "div",
            { style: { fontSize: 10.5, fontWeight: 600, letterSpacing: "0.08em", textTransform: "uppercase", color: "#8a93a6", margin: "0 0 2px" } },
            grp.title
          ),
          rows.map(function (ch) { return checkRow(ch, grp.status === "pass"); })
        );
      }),
      el("p", { style: { fontSize: 10.5, color: "#8a93a6", margin: "4px 0 0", lineHeight: 1.5 } }, "Live content grade. Crawler-access checks run in the site scan after publish.")
    );
  }

  function Sidebar() {
    var gs = useState(null);
    var grade = gs[0];
    var setGrade = gs[1];
    var ls = useState(false);
    var loading = ls[0];
    var setLoading = ls[1];
    var es = useState(null);
    var err = es[0];
    var setErr = es[1];

    var check = useCallback(function () {
      var editor = select("core/editor");
      if (!editor) return;
      setLoading(true);
      setErr(null);
      apiFetch({
        path: "/botsbrief/v1/grade-post",
        method: "POST",
        data: { post_id: editor.getCurrentPostId(), content: editor.getEditedPostContent() },
      })
        .then(function (g) {
          setGrade(g);
        })
        .catch(function (x) {
          setErr((x && x.message) || "failed");
        })
        .then(function () {
          setLoading(false);
        });
    }, []);

    useEffect(function () {
      check();
    }, []);

    return el(
      Fragment,
      null,
      PluginSidebarMoreMenuItem
        ? el(PluginSidebarMoreMenuItem, { target: "botsbrief-readiness", icon: icon() }, "AI Readiness")
        : null,
      el(
        PluginSidebar,
        { name: "botsbrief-readiness", title: "AI Readiness", icon: icon() },
        el(
          "div",
          { style: { padding: 16 } },
          el(Button, { variant: "secondary", onClick: check, disabled: loading, style: { marginBottom: 12 } }, loading ? "Checking…" : "Check now"),
          loading && !grade ? el(Spinner, null) : null,
          err ? el("p", { style: { color: "#d23b2e", fontSize: 12 } }, "Could not grade: " + err) : null,
          grade ? report(grade) : null
        )
      )
    );
  }

  registerPlugin("botsbrief", { render: Sidebar, icon: icon() });
})(window.wp);
