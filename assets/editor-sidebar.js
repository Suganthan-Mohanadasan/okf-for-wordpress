/**
 * BotsBrief block-editor sidebar: the per-post AI readiness grade, shown as you
 * write (the Yoast pattern). Uses WordPress's own editor globals (wp.element,
 * wp.editor, wp.components, wp.data, wp.apiFetch), so it needs no build step.
 * Grades the live editor content over botsbrief/v1/grade-post (content-scope,
 * no self-fetch); crawler-access checks run in the site scan after publish.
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

  function band(s) {
    if (s === null || s === undefined) return "#5b6573";
    if (s >= 75) return "#16a34a";
    if (s >= 60) return "#b45309";
    if (s >= 40) return "#ea580c";
    return "#dc2626";
  }
  var DOT = { pass: "#16a34a", warn: "#b45309", fail: "#dc2626", na: "#9aa4b0" };

  function icon() {
    return el(
      "svg",
      { width: 20, height: 20, viewBox: "0 0 24 24", fill: "none", "aria-hidden": true },
      el("circle", { cx: 12, cy: 12, r: 9, stroke: "#2c5e9c", strokeWidth: 2 }),
      el("path", { d: "M12 12 L12 6 M12 12 L16 14", stroke: "#2c5e9c", strokeWidth: 2, strokeLinecap: "round" })
    );
  }

  function checks(cat) {
    return (cat.checks || []).map(function (ch) {
      return el(
        "div",
        { key: ch.id, style: { display: "flex", gap: 8, alignItems: "baseline", margin: "5px 0", fontSize: 12 } },
        el("span", { style: { flex: "0 0 7px", width: 7, height: 7, borderRadius: 7, marginTop: 4, background: DOT[ch.status] || DOT.na } }),
        el("span", { style: { color: "#1e2127" } }, ch.label)
      );
    });
  }

  function category(cat) {
    return el(
      "div",
      { key: cat.key, style: { margin: "14px 0" } },
      el(
        "div",
        { style: { display: "flex", justifyContent: "space-between", alignItems: "baseline" } },
        el("strong", { style: { fontSize: 13 } }, cat.label),
        el("span", { style: { fontWeight: 700, color: cat.pending ? "#9aa4b0" : band(cat.score) } }, cat.pending ? "soon" : cat.score)
      ),
      el(
        "div",
        { style: { height: 6, background: "#e8ebee", borderRadius: 99, overflow: "hidden", margin: "5px 0" } },
        el("div", { style: { height: "100%", width: (cat.score || 0) + "%", background: band(cat.score) } })
      ),
      cat.pending ? null : checks(cat)
    );
  }

  function report(g) {
    return el(
      "div",
      null,
      el(
        "div",
        { style: { display: "flex", alignItems: "baseline", gap: 8, marginBottom: 4 } },
        el("span", { style: { fontSize: 30, fontWeight: 800, lineHeight: 1, color: band(g.score) } }, g.score == null ? "?" : g.score),
        el("span", { style: { color: "#5b6573" } }, "/ 100"),
        el("span", { style: { marginLeft: "auto", fontWeight: 800, color: band(g.score) } }, "Grade " + (g.letter || "?"))
      ),
      el("p", { style: { fontSize: 11, color: "#5b6573", margin: "0 0 4px" } }, "Live content grade. Crawler-access checks run after publish."),
      (g.categories || []).map(category)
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
          err ? el("p", { style: { color: "#cc1818", fontSize: 12 } }, "Could not grade: " + err) : null,
          grade ? report(grade) : null
        )
      )
    );
  }

  registerPlugin("botsbrief", { render: Sidebar, icon: icon() });
})(window.wp);
