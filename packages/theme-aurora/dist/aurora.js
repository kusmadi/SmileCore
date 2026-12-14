const kt = /* @__PURE__ */ Symbol("$state"), Ua = /* @__PURE__ */ Symbol("component"), ei = /* @__PURE__ */ Symbol("legacy props"), ti = /* @__PURE__ */ Symbol(""), qa = /* @__PURE__ */ Symbol("attributes"), qr = /* @__PURE__ */ Symbol("class"), Gr = /* @__PURE__ */ Symbol("style"), jr = /* @__PURE__ */ Symbol("text"), or = /* @__PURE__ */ Symbol("form reset");
const Kr = new class extends Error {
  name = "StaleReactionError";
  message = "The reaction that called `getAbortSignal()` was re-run or destroyed";
}(), ri = (
  // We gotta write it like this because after downleveling the pure comment may end up in the wrong location
  !!globalThis.document?.contentType && /* @__PURE__ */ globalThis.document.contentType.includes("xml")
), ai = 1, ni = 2, Ga = 4, ii = 8, li = 16, si = 1, oi = 4, ci = 8, ui = 16, ja = 1, fi = 2, di = {}, xe = /* @__PURE__ */ Symbol("uninitialized"), Ka = "http://www.w3.org/1999/xhtml", vi = "http://www.w3.org/2000/svg", _i = "http://www.w3.org/1998/Math/MathML", Wa = !1;
function hi() {
  console.warn("https://svelte.dev/e/derived_inert");
}
function gi() {
  console.warn("https://svelte.dev/e/select_multiple_invalid_value");
}
var wr = Array.isArray, mi = Array.prototype.indexOf, Vt = Array.prototype.includes, na = Array.from, Za = Object.defineProperty, Nt = Object.getOwnPropertyDescriptor, bi = Object.getOwnPropertyDescriptors, Ei = Object.prototype, yi = Array.prototype, Xa = Object.getPrototypeOf, pa = Object.isExtensible;
const De = () => {
};
function wi(t) {
  for (var e = 0; e < t.length; e++)
    t[e]();
}
function Ja() {
  var t, e, r = new Promise((a, n) => {
    t = a, e = n;
  });
  return { promise: r, resolve: t, reject: e };
}
function pi(t, e) {
  if (Array.isArray(t))
    return t;
  if (!(Symbol.iterator in t)) {
    const a = Math.min(
      e,
      /** @type {ArrayLike<T>} */
      t.length
    );
    return Array.from({ length: a }, (n, i) => (
      /** @type {ArrayLike<T>} */
      t[i]
    ));
  }
  const r = [];
  for (const a of t)
    if (r.push(a), r.length === e) break;
  return r;
}
function xi(t) {
  var e = ve;
  if (e === null)
    return t;
  if ((e.f & 32768) === 0 && (e.f & 4) === 0)
    throw t;
  jt(t, e);
}
function jt(t, e) {
  if (t === di)
    throw t;
  if (!(e !== null && (e.f & 16384) !== 0)) {
    for (; e !== null; ) {
      if ((e.f & 128) !== 0 && (e.f & 33570816) === 0) {
        if ((e.f & 32768) === 0)
          throw t;
        try {
          e.b.error(t);
          return;
        } catch (r) {
          t = r;
        }
      }
      e = e.parent;
    }
    throw t;
  }
}
function Ti(t, e, r) {
  throw new Error("https://svelte.dev/e/each_key_duplicate");
}
function ki(t) {
  throw new Error("https://svelte.dev/e/effect_in_teardown");
}
function Ri() {
  throw new Error("https://svelte.dev/e/effect_in_unowned_derived");
}
function Ci(t) {
  throw new Error("https://svelte.dev/e/effect_orphan");
}
function Ai() {
  throw new Error("https://svelte.dev/e/effect_update_depth_exceeded");
}
function Si(t) {
  throw new Error("https://svelte.dev/e/props_invalid_value");
}
function Di() {
  throw new Error("https://svelte.dev/e/state_descriptors_fixed");
}
function Ni() {
  throw new Error("https://svelte.dev/e/state_prototype_fixed");
}
function Fi() {
  throw new Error("https://svelte.dev/e/state_unsafe_mutation");
}
let Mi = !1, ia = !1, ze = null;
function vr(t) {
  ze = t;
}
function se(t, e = !1, r) {
  ze = {
    p: ze,
    i: !1,
    c: null,
    e: null,
    s: t,
    x: null,
    r: (
      /** @type {Effect} */
      ve
    ),
    l: null
  };
}
function oe(t) {
  var e = (
    /** @type {ComponentContext} */
    ze
  ), r = e.e;
  if (r !== null) {
    e.e = null;
    for (var a of r)
      fn(a);
  }
  return e.i = !0, ze = e.p, Qa(t);
}
function Qa(t = {}) {
  return Za(t, Ua, { value: !0 }), t;
}
function $a() {
  return !0;
}
let xt = [];
function en() {
  var t = xt;
  xt = [], wi(t);
}
function Ot(t) {
  if (xt.length === 0 && !qt) {
    var e = xt;
    queueMicrotask(() => {
      e === xt && en();
    });
  }
  xt.push(t);
}
function Oi() {
  for (; xt.length > 0; )
    en();
}
function tn(t) {
  return t === this.v;
}
function Ii(t, e) {
  return t != t ? e == e : t !== e || t !== null && typeof t == "object" || typeof t == "function";
}
function rn(t) {
  return !Ii(t, this.v);
}
let an = null;
function Li(t, e, r, a) {
  var n = (
    /** @type {Effect} */
    ve
  ), i = e.map(Kt), l = t.filter((v) => !v.settled);
  if (l.length > 0) {
    var c = Pi(), o = ln(), u = l.length === 1 ? l[0].promise : Promise.all(l.map((v) => v.promise));
    u.then(() => {
      if ((n.f & 16384) === 0) {
        c(l[0].run.get_batch());
        try {
          d();
        } catch (v) {
          jt(v, n);
        }
        nn();
      }
    }).finally(o);
  } else
    d();
  function d() {
    if (!t.some((g) => g.failed)) {
      if (r.length === 0) {
        a(i);
        return;
      }
      var v = r.map((g) => /* @__PURE__ */ Bi(g)), h = null;
      Rr(() => {
        for (var g of v)
          if (zi(g)) {
            s(g);
            return;
          }
        h !== null ? ee.revalidate_branch(h) : h = Pt(() => {
          try {
            a([...i, ...v]);
          } catch (f) {
            jt(f, n);
          }
        });
      }, 65536);
    }
  }
}
function Pi() {
  var t = (
    /** @type {Effect} */
    ve
  ), e = ie, r = ze, a = (
    /** @type {Batch} */
    ee
  );
  return function(i = a) {
    ht(t), tt(e), vr(r), i !== null && (t.f & 16384) === 0 && It(i).activate();
  };
}
function nn(t = !0) {
  ht(null), tt(null), vr(null), t && ee?.deactivate();
}
let Yi = null;
function ln() {
  for (var t = (
    /** @type {Effect} */
    ve
  ), e = t.b, r = It(
    /** @type {Batch} */
    ee
  ), a = e; a && !a.is_pending; )
    a = a.parent;
  return r.increment(t), a?.increment(t, r), e?.update_effect_pending(1), () => {
    It(r).decrement(t), a?.decrement(t, r), e?.update_effect_pending(-1);
  };
}
function It(t) {
  for (; t.merged !== null; ) t = t.merged;
  return t;
}
const Vi = -7169;
function Se(t, e) {
  t.f = t.f & Vi | e;
}
function tr(t) {
  (t.f & 512) !== 0 || t.edges === null ? Se(t, 1024) : Se(t, 4096);
}
// @__NO_SIDE_EFFECTS__
function Kt(t) {
  var e = 2050;
  return ve !== null && (ve.f |= 524288), {
    ctx: ze,
    deps: null,
    dv: null,
    edges: null,
    effects: null,
    equals: tn,
    f: e,
    fn: t,
    reactions: null,
    rv: 0,
    v: (
      /** @type {V} */
      xe
    ),
    wv: 0,
    parent: ve,
    ac: null
  };
}
const Dt = /* @__PURE__ */ Symbol("obsolete");
// @__NO_SIDE_EFFECTS__
function Bi(t, e, r, a) {
  var n = Wt(
    /** @type {V} */
    xe
  );
  n.f |= 4194304;
  var i = /* @__PURE__ */ new Set(), l = Yi;
  return nl(() => {
    var c = (
      /** @type {Effect} */
      ve
    ), o = Ja();
    try {
      var u = t();
      if (u === xe) return;
      var d = Promise.resolve(u), v = Me?.signal;
      d.then(
        (_) => {
          v?.aborted || o.resolve(_);
        },
        (_) => {
          v?.aborted || _ === Kr && l === null || o.reject(_ === Kr ? Dt : _);
        }
      ).finally(nn);
    } catch (_) {
      o.reject(_);
    }
    var h = (
      /** @type {Batch} */
      ee
    ), g = ln();
    h.async_deriveds.get(c)?.reject(Dt), i.add(o), h.async_deriveds.set(c, o);
    const f = (_, m = void 0) => {
      if (g(), i.delete(o), !(m && m === Dt)) {
        var C = n.equals(_) && !m && (n.f & 8388608) === 0;
        It(h).capture(n, m ?? _, C, !!m), a?.(m), a = void 0;
      }
    };
    o.promise.then(f, (_) => f(null, _ || "unknown"));
  }), Tr(() => {
    for (const c of i)
      c.reject(Dt);
  }), n;
}
function zi(t) {
  return (he?.get(t) ?? t).v === xe;
}
// @__NO_SIDE_EFFECTS__
function U(t) {
  const e = /* @__PURE__ */ Kt(t);
  return yn(e), e;
}
// @__NO_SIDE_EFFECTS__
function sn(t) {
  const e = /* @__PURE__ */ Kt(t);
  return e.equals = rn, e;
}
function Hi(t) {
  var e = t.effects;
  if (e !== null) {
    t.effects = null;
    for (var r = 0; r < e.length; r += 1)
      dt(
        /** @type {Effect} */
        e[r]
      );
  }
}
function pr(t) {
  var e = ve, r = t.parent;
  if (!at && r !== null && t.v !== xe && // if it was never evaluated before, it's guaranteed to fail downstream, so we try to execute instead
  (r.f & 24576) !== 0)
    return hi(), tr(t), t.v;
  ht(r);
  try {
    return Hi(t), kn(t);
  } finally {
    ht(e);
  }
}
function xr(t) {
  var e = (
    /** @type {Derived} */
    t
  );
  if (Ar(e)) {
    var r = be?.records, a = r?.get(e);
    a !== void 0 && mr(a.deps, a.dv) ? (r.delete(e), An(e, a)) : pr(e);
  }
}
function la(t) {
  var e = (
    /** @type {Map<Derived, Derived | DerivedRecord | BatchValue>} */
    Ze
  ), r = e.get(t);
  if (r !== void 0) return r;
  var a = (
    /** @type {Batch} */
    be
  ), n = (
    /** @type {Map<Value, BatchValue>} */
    he.get(t)
  ), i = n ?? t, l = n === void 0 ? (t.f & 67108864) !== 0 : n.assigned, c = (
    /** @type {DerivedRecord | undefined} */
    a.get_record(t)
  );
  return l && !da((c ?? t).deps, i.wv) ? r = i : c !== void 0 && mr(c.deps, c.dv) ? r = c : n === void 0 && !l && t.dv !== null && mr(t.deps, t.dv) ? r = t : (pr(t), r = /** @type {DerivedRecord | undefined} */
  a.records?.get(t) ?? t), (t.f & 512) !== 0 && e.set(t, r), r;
}
function Ui(t) {
  if (t.effects !== null)
    for (const e of t.effects)
      (e.teardown || (e.f & 134217728) !== 0) && (e.teardown?.(), _a(e), e.fn !== null && (e.teardown = De), ha(e), sa(e));
}
function on(t) {
  if (t.effects !== null)
    for (const e of t.effects)
      e.teardown && e.fn !== null && Yt(e);
}
let _r = /* @__PURE__ */ new Set(), cn = !1;
function Wt(t, e) {
  var r = {
    f: 0,
    v: t,
    reactions: null,
    equals: tn,
    rv: 0,
    wv: 0
  };
  return r;
}
// @__NO_SIDE_EFFECTS__
function ue(t, e) {
  const r = Wt(t);
  return yn(r), r;
}
// @__NO_SIDE_EFFECTS__
function qi(t, e = !1, r = !0) {
  const a = Wt(t);
  return e || (a.equals = rn), a;
}
function cr(t) {
  ie !== null && // since we are untracking the function inside `$inspect.with` we need to add this check
  // to ensure we error if state is set inside an inspect effect
  (!Xe || (ie.f & 131072) !== 0) && $a() && (ie.f & 4325394) !== 0 && (et === null || !et.has(t)) && Fi();
}
function X(t, e, r = !1) {
  return cr(t), vt(t, e, r);
}
function vt(t, e, r = !1) {
  let a = r ? $e(e) : e;
  return Wr(t, a, ur);
}
function Wr(t, e, r = null) {
  var a = t.equals(e) && (t.f & 8388608) === 0, n = he?.get(t);
  if (!a || n !== void 0 && (n.e || !t.equals.call(n, e))) {
    var i = Lt.ensure();
    (t.f & 67110914) === 2050 && pr(
      /** @type {Derived} */
      t
    ), i.capture(t, e, a, !1, r), ve !== null && (ve.f & 1024) !== 0 && (ve.f & 96) === 0 && (Ue === null ? sl([t]) : Ue.push(t));
  } else at && un(t);
  return e;
}
function Gi() {
  cn = !1, el(ji);
}
function ji() {
  for (const t of _r) {
    (t.f & 1024) !== 0 && Se(t, 4096);
    let e;
    try {
      e = Ar(t);
    } catch {
      e = !0;
    }
    e && Yt(t);
  }
  _r.clear();
}
function Mr(t) {
  vt(t, t.v + 1);
}
let Fe = null, wt = null, ee = null, nr = null, Te = null;
function Zr(t) {
  Te = t;
}
function hr(t) {
  var e = Te = {
    reverted_values: new Map(Te?.reverted_values),
    derived_cache: /* @__PURE__ */ new Map(),
    parent: Te
  };
  for (const [r, a] of t ?? []) e.reverted_values.set(r, a);
  return e;
}
function un(t) {
  for (var e = Te; e !== null; e = e.parent)
    e.reverted_values.delete(t), e.derived_cache.clear();
}
let he = null, Ze = null, be = null, Xr = null;
var ir = /* @__PURE__ */ new Set();
let qt = !1, Gt = null, ur = null;
var xa = 0, pt = null, Or = 0;
let Ki = 1, Ir = null;
class Lt {
  id = Ki++;
  /** True as soon as `#process` was called */
  started = !1;
  linked = !0;
  /** @type {Batch | null} */
  prev = null;
  /** @type {Batch | null} */
  next = null;
  /** @type {Map<Effect, ReturnType<typeof deferred<any>>>} */
  async_deriveds = /* @__PURE__ */ new Map();
  /**
   * The current values (and their versions) of any sources that are updated in this batch,
   * including deriveds that were overridden via assignment — until it commits them (see `#commit`).
   * Its keys are those of `this.previous`, plus the sources this batch gave their first value. `e` says whether
   * the value is an error
   * @type {Map<Value, BatchValue>}
   */
  current = /* @__PURE__ */ new Map();
  /**
   * The values (and their versions) of any sources that are updated in this batch _before_ those updates took place.
   * For a derived, `assigned` says whether its value before was assigned, too (otherwise it was computed).
   * A source that this batch gave its first value (e.g. an async expression that resolved for the first time) has
   * no entry: there's no value from before it, so other views can't undo the write, and teardowns don't revert it.
   * @type {Map<Value, BatchValue>}
   */
  previous = /* @__PURE__ */ new Map();
  /**
   * Results of reactions that belong to this batch rather than to the real world:
   * deriveds evaluated in this batch's view of the world with values that are not the
   * latest ones, and block/async effects that ran while this batch was processed.
   * Effect records become global state when the batch commits (see `promote_record`)
   * @type {Map<Reaction, BatchRecord> | null}
   */
  records = null;
  /**
   * Earlier batches whose changes are part of this batch's view of the world, because
   * they intersect with it (this batch will be merged into them, see `#merge`)
   * @type {Batch[]}
   */
  folded = [];
  /**
   * When the batch is committed (and the DOM is updated), we need to remove old branches
   * and append new ones by calling the functions added inside (if/each/key/etc) blocks.
   * Each callback maps to the writes that apply in the teardowns it causes, if it was added
   * while block effects re-ran eagerly (see `eager_block_writes`)
   * @type {Map<(batch: Batch) => void, Map<Value, BatchValue> | null>}
   */
  #t = /* @__PURE__ */ new Map();
  /**
   * If a fork is discarded, we need to destroy any effects that are no longer needed
   * (see `#commit_callbacks`)
   * @type {Map<(batch: Batch) => void, Map<Value, BatchValue> | null>}
   */
  #r = /* @__PURE__ */ new Map();
  /**
   * Async effects that are currently in flight
   * @type {Map<Effect, number>}
   */
  #e = /* @__PURE__ */ new Map();
  /**
   * A deferred that resolves when the batch is committed, used with `settled()`
   * TODO replace with Promise.withResolvers once supported widely enough
   * @type {{ promise: Promise<void>, resolve: (value?: any) => void, reject: (reason: unknown) => void } | null}
   */
  #i = null;
  /**
   * Effects to (re-)validate when this batch is processed next, and their status (DIRTY or MAYBE_DIRTY):
   * those that were scheduled while it wasn't being processed (see {@link schedule}), and those whose run
   * was deferred because it has pending work (see `#defer_effects`)
   * @type {Map<Effect, number>}
   */
  #a = /* @__PURE__ */ new Map();
  /**
   * Effects that were scheduled in this batch but not yet 'resolved' into the
   * root effects that need to be flushed. Resolving — the upwards traversal that
   * marks the path to each effect on the shared effect tree (see #resolve) — is
   * deferred until the batch is processed, so that the markers are created and
   * consumed within a single traversal. Scheduling into other batches (which can
   * happen concurrently, e.g. while a batch is committed) can therefore never
   * observe (and be confused by) this batch's markers.
   * May contain duplicates — deduplication happens during resolving
   * @type {Effect[]}
   */
  #n = [];
  /**
   * Branches that still exist, but will be destroyed when this batch
   * is committed — we skip over these during `#process`
   * @type {Set<Effect>}
   */
  #l = /* @__PURE__ */ new Set();
  /**
   * Branches that this batch selected (see `unskip_effect`). A branch that is offscreen until
   * it is committed (see `EFFECT_OFFSCREEN`) only exists in the views of the batches that selected it
   * @type {Set<Effect>}
   */
  #s = /* @__PURE__ */ new Set();
  is_fork = !1;
  /**
   * The batch that this one was merged into, if any (see `#merge`). Its async work that is still in flight
   * continues as part of that one
   * @type {Batch | null}
   */
  merged = null;
  /**
   * Batches whose runs this batch aborted. Merge into them before waiting for pending work.
   * Requests belong to this batch because a synchronous derived can abort outside traversal,
   * before an unrelated batch is processed (e.g. a fork being committed).
   * @type {Set<Batch>}
   */
  merge_requests = /* @__PURE__ */ new Set();
  #c = !1;
  constructor() {
    wt === null ? Fe = wt = this : (wt.next = this, this.prev = wt), wt = this;
  }
  #v() {
    if (this.is_fork) return !0;
    for (const e of this.#e.keys())
      if (this.is_blocked_by(e))
        return !0;
    return !1;
  }
  /**
   * Whether `effect` is a branch that this batch skips, or that only exists offscreen for other batches
   * @param {Effect} effect
   */
  #u(e) {
    return this.#l.has(e) || (e.f & 33554432) !== 0 && !this.#s.has(e);
  }
  /**
   * Whether `effect` is inside a branch that this batch skips, i.e. doesn't exist in its view of the world
   * @param {Effect} effect
   */
  is_skipped(e) {
    for (var r = (
      /** @type {Effect | null} */
      e
    ); r !== null; r = r.parent)
      if (this.#u(r)) return !0;
    return !1;
  }
  /**
   * Whether async work in `effect` holds up this batch — or, with `root`, the boundary whose content `root` is.
   * It doesn't if the effect is inside a branch that this batch skips (the branch is going to be destroyed),
   * or inside a boundary that is pending (which shows its pending snippet in the meantime).
   * Unlike a skipped branch, the content of a pending boundary does exist in the view of the batch: its
   * effects are still re-validated (see `#revalidate`), they just don't keep the batch from committing
   * @param {Effect} effect
   * @param {Effect | null} [root]
   */
  is_blocked_by(e, r = null) {
    for (var a = (
      /** @type {Effect | null} */
      e
    ); a !== null && a !== r; a = a.parent)
      if (this.#u(a) || (a.f & 16512) === 128 && /** @type {Boundary} */
      a.b.is_pending)
        return !1;
    return !0;
  }
  /**
   * @param {Effect} effect
   */
  skip_effect(e) {
    this.#l.add(e), this.#s.delete(e);
  }
  /**
   * @param {Effect} effect
   */
  unskip_effect(e) {
    (this.#l.delete(e) || !this.#s.has(e) && ((e.f & 33554432) !== 0 || this.folded.some((r) => r.#l.has(e)))) && this.revalidate_branch(e), this.#s.add(e);
  }
  /**
   * Like `unskip_effect`, for a branch that was just created offscreen while this batch is processed.
   * Its effects ran in this batch's view of the world when they were created, so there's nothing to re-validate
   * TODO can we skip revalidation in `unskip_effect` in more cases, by detecting whether things changed
   * inside a branch while it was skipped?
   * @param {Effect} effect
   */
  unskip_new_effect(e) {
    this.#s.add(e);
  }
  /**
   * @param {Effect} effect
   */
  revalidate_branch(e) {
    for (var r = e.first; r !== null; r = r.next) {
      var a = r.f;
      (a & 24576) === 0 && !this.#u(r) && ((a & 131168) === 0 && r.fn !== null && this.schedule(r, 4096), this.revalidate_branch(r));
    }
  }
  /**
   * Convert the effects that were scheduled in this batch into the root effects
   * that need to be traversed, marking the path to each effect (by clearing the
   * `CLEAN` flag on ancestor branches) so that the traversal can find them.
   * This happens right before traversal rather than at scheduling time, so that
   * the markers left on the (shared) effect tree are created and consumed within
   * a single traversal — scheduling into other batches can never observe them
   * @returns {Effect[]}
   */
  #E() {
    var e = [];
    for (const i of this.#n)
      if (!((i.f & 16384) !== 0 || (i.f & 6144) === 0)) {
        for (var r = i, a = !1; r.parent !== null; ) {
          r = r.parent;
          var n = r.f;
          if ((n & 96) !== 0) {
            if ((n & 1024) === 0) {
              a = !0;
              break;
            }
            r.f ^= 1024;
          }
        }
        a || e.push(r);
      }
    return this.#n = [], e;
  }
  #_() {
    for (var e = this; e !== null; )
      e = e.#y();
  }
  /**
   * Processes this batch and returns the batch that needs to be processed next, if any
   * @returns {Batch | null}
   */
  #y() {
    if (ee = nr = this, Te?.derived_cache.clear(), this.started = !0, Ir = this.id, this.#a.size > 0) {
      for (const [f, _] of this.#a) this.#m(f, _);
      this.#a.clear();
    }
    this.activate();
    for (var e = Gt = [], r = [], a = [], n = ur = []; this.#n.length > 0; ) {
      xa++ > 1e3 && (this.#d(), Xi());
      for (const f of this.#E())
        try {
          this.#p(f, e, r, a);
        } catch (_) {
          throw Jr(f, !0), this.#v() || this.discard(), _;
        }
      if (this.#n.length > 0) {
        for (const f of r) this.#n.push(f);
        for (const f of e) this.#n.push(f);
        r.length = 0, e.length = 0;
      }
    }
    if (ee = null, n.length > 0) {
      var i = Lt.ensure();
      for (const f of n)
        (f.f & 1024) === 0 && i.schedule(f, 4096);
    }
    if (Gt = null, ur = null, this.merge_requests.size > 0) {
      const f = Array.from(this.merge_requests, It).filter((_) => _ !== this && _.linked && !_.is_fork).sort((_, m) => _.id - m.id);
      if (this.merge_requests.clear(), f.length > 0) {
        this.#o(r), this.#o(e);
        for (var l = this, c = f.length; c--; ) {
          var o = f[c];
          o !== l && (o.#h(l), l = o);
        }
        return l;
      }
    }
    if (this.#v()) {
      this.#o(r), this.#o(e);
      for (const f of this.#l)
        Jr(f);
      return n.length > 0 ? (
        /** @type {Batch} */
        /** @type {unknown} */
        ee
      ) : null;
    }
    const u = this.#x();
    if (u)
      return this.#o(r), this.#o(e), u.#h(this), u;
    for (const f of a)
      f.is_pending && f.is_ready(this) && f.reveal(e);
    this.#b(!0), this.#g(this.#t);
    var d = lr, v = Ft;
    try {
      lr = !0;
      var h = Ta(r);
      Ta(e, h);
    } finally {
      lr = d, Ft = v;
    }
    this.#i?.resolve();
    var g = (
      /** @type {Batch | null} */
      /** @type {unknown} */
      ee
    );
    if (this.#e.size === 0 && (this.#n.length === 0 || g !== null) && this.#d(), g !== null && Te !== null)
      for (const [f, _] of Te.reverted_values)
        g.previous.get(f)?.wv !== _.wv && Te.reverted_values.delete(f);
    return g;
  }
  /**
   * Schedule the reactions that (transitively) depend on `sources` for re-validation in this batch.
   * They are marked MAYBE_DIRTY, which means that they are only re-run if the exact versions
   * of their dependencies differ from the ones they last saw (in this batch's view of the world)
   * @param {Iterable<Source>} sources
   */
  #w(e) {
    var r = new Set(e), a = /* @__PURE__ */ new Set();
    for (const c of r) {
      var n = c.reactions;
      if (n !== null)
        for (const o of n) {
          var i = o.f;
          if ((i & 2) !== 0) {
            (i & 1024) !== 0 && Se(o, 4096), r.add(
              /** @type {Derived} */
              o
            );
            continue;
          }
          var l = (
            /** @type {Effect} */
            o
          );
          a.has(l) || (a.add(l), (i & 155648) === 0 && // branches that this batch skips don't exist in its view of the world
          !this.is_skipped(l) && this.schedule(l, 4096));
        }
    }
  }
  /**
   * Traverse the effect tree, executing effects or stashing
   * them for later execution as appropriate
   * @param {Effect} root
   * @param {Effect[]} effects
   * @param {Effect[]} render_effects
   * @param {Boundary[]} revealed_boundaries
   */
  #p(e, r, a, n) {
    e.f ^= 1024;
    for (var i = e.first; i !== null; ) {
      var l = i.f, c = (l & 96) !== 0, o = c && (l & 1024) !== 0, u = o || (l & 139264) !== 0 || this.#u(i);
      if (!u && i.fn !== null) {
        c ? i.f ^= 1024 : (l & 4) !== 0 ? r.push(i) : Ar(i) && Yt(i);
        var d = i.first;
        if (d !== null) {
          i = d;
          continue;
        }
      }
      for (; i !== null; ) {
        if ((i.f & 16512) === 128) {
          var v = (
            /** @type {Boundary} */
            i.b
          );
          v.is_pending && v.is_ready(this) && n.push(v);
        }
        var h = i.next;
        if (h !== null) {
          i = h;
          break;
        }
        i = i.parent;
      }
    }
  }
  #x() {
    for (var e = this.prev; e !== null; e = e.prev)
      if (!e.is_fork && this.#T(e)) return e;
    return null;
  }
  /** @param {Batch} batch */
  #T(e) {
    for (const r of this.current.keys())
      if (e.current.has(r)) return !0;
    return !1;
  }
  /**
   * Take over the writes of a later batch that depends on this one, because it finished first
   * or aborted one of this batch's runs.
   * Values it produced (async results, deriveds) remain valid; block effects select their
   * branches again for this batch, if needed (their selections are keyed by batch)
   * @param {Batch} batch
   */
  #h(e) {
    for (const n of e.merge_requests) this.merge_requests.add(n);
    e.merge_requests.clear();
    for (const [n, i] of e.current) {
      if (!this.previous.has(n)) {
        const l = e.previous.get(n);
        l && this.previous.set(n, l);
      }
      this.current.set(n, i);
    }
    for (const [n, i] of e.async_deriveds) {
      const l = this.async_deriveds.get(n);
      l && l !== i && i.promise.then(l.resolve, l.reject), this.async_deriveds.set(n, i);
    }
    for (const [n, i] of e.records ?? [])
      if ((n.f & 16) === 0) {
        var r = this.records?.get(n);
        (this.records ??= /* @__PURE__ */ new Map()).set(n, i), e.records?.delete(n), br(n, r);
      }
    if (e.async_deriveds.clear(), e.#e.size > 0) {
      for (const [n, i] of e.#e)
        this.#e.set(n, (this.#e.get(n) ?? 0) + i);
      e.#e.clear();
    }
    if (e.#a.size > 0) {
      for (const [n, i] of e.#a)
        this.#f(n, i);
      e.#a.clear();
    }
    const a = () => e.discard();
    this.oncommit(a), this.ondiscard(a), e.merged = this, e.#d();
  }
  /**
   * Note that `effect` needs to be (re-)validated, without downgrading a DIRTY effect to MAYBE_DIRTY
   * @param {Effect} effect
   * @param {number} status DIRTY or MAYBE_DIRTY
   */
  #f(e, r) {
    (r === 2048 || this.#a.get(e) !== 2048) && this.#a.set(e, r);
  }
  /**
   * @param {Effect[]} effects
   */
  #o(e) {
    for (var r = 0; r < e.length; r += 1) {
      var a = e[r], n = a.f & 6144;
      n !== 0 && (this.#f(a, a.dv === null ? 4096 : n), Se(a, 1024));
    }
  }
  /**
   * Associate a change to a given source with the current
   * batch, noting its previous and current values (and versions).
   * The source itself is only updated if this is its latest value, i.e. unless this
   * is a fork (whose writes only exist in its own view of the world) or a later batch
   * already wrote to it (e.g. because an async expression resolved in an earlier batch).
   * @param {Value} source
   * @param {any} value
   * @param {boolean} same whether the value equals the real one (it can, if this batch sees another one, see
   * `internal_set`) — in which case the source isn't updated, and the value gets the same version
   * @param {boolean} [error] whether the value is an error (thrown when read, see `runtime.js#get`)
   * @param {Effect[] | null} [updated_during_traversal]
   */
  capture(e, r, a, n = !1, i = null) {
    var l = this.previous.get(e), c = Qi(this, e);
    l === void 0 && (l = c?.previous.get(e), l === void 0 && e.v !== xe && (l = {
      v: e.v,
      wv: e.wv,
      e: (e.f & 8388608) !== 0,
      assigned: (e.f & 67108864) !== 0
    }), l !== void 0 && this.previous.set(e, l)), at ? un(e) : l !== void 0 && (Te?.reverted_values.set(e, l), Te?.derived_cache.clear());
    var o = {
      v: r,
      wv: a ? e.wv : fa(),
      e: n,
      // a write to a derived is an assignment
      assigned: (e.f & 2) !== 0,
      async: (e.f & 4194304) !== 0
    };
    this.current.set(e, o), lr && (Ft ??= /* @__PURE__ */ new Set()).add(e), he?.set(e, o), Ze?.delete(
      /** @type {Derived} */
      e
    ), !this.is_fork && c !== null && c.previous.set(e, o), !this.is_fork && !a && c === null && $i(e, o), a || (pt = null, Or = 0, this.mark(e, 2048, i), pt = null, _r.size > 0 && !cn && Gi());
  }
  deactivate() {
    ee = nr = he = Ze = be = null;
  }
  flush() {
    var e = hr(this.previous);
    try {
      if (this.#_(), ir.size > 0)
        for (const r of ir)
          ir.delete(r), r.linked && !r.#c && r.#_();
    } finally {
      xa = 0, Xr = null, Gt = null, ur = null, Te = e.parent, this.deactivate();
    }
  }
  discard() {
    this.#g(this.#r);
    for (const e of this.async_deriveds.values())
      e.reject(Dt);
    this.#d(), this.#i?.resolve();
  }
  #k() {
    for (let i = Fe; i !== null; i = i.next)
      if (i !== this) {
        var e = i.id < this.id, r = [];
        for (const [l, c] of this.current) {
          var a = i.current.get(l);
          if (a !== void 0)
            if (e && c.v !== a.v && !a.async)
              i.current.set(l, c);
            else
              continue;
          r.push(l);
        }
        if (!(!i.started || i.current.size === 0)) {
          var n = !0;
          for (const l of i.current.keys())
            if (!this.current.has(l)) {
              n = !1;
              break;
            }
          n && e ? i.discard() : r.length > 0 && (i.#w(r), ir.add(i));
        }
      }
    this.current.clear(), this.previous.clear();
  }
  /**
   * Make this batch's writes the real world, part of every other batch's view (see `#commit`).
   * If it has pending work it stays linked, coming first from now on (see `#move_to_front`)
   */
  commit_writes() {
    this.#k(), this.linked && this.prev !== null && this.#R();
  }
  /**
   * @param {Effect} effect
   */
  increment(e) {
    var r = this.#e.get(e) ?? 0;
    this.#e.set(e, r + 1);
  }
  /**
   * @param {Effect} effect
   */
  decrement(e) {
    var r = this.#e.get(e) ?? 0;
    r === 1 ? this.#e.delete(e) : this.#e.set(e, r - 1), !this.#c && (this.#c = !0, Ot(() => {
      this.#c = !1, this.linked && this.flush();
    }));
  }
  /** @param {(batch: Batch) => void} fn */
  oncommit(e) {
    this.#t.set(e, _t?.size ? _t : null);
  }
  /** @param {(batch: Batch) => void} fn */
  ondiscard(e) {
    this.#r.set(e, _t?.size ? _t : null);
  }
  /**
   * Runs the commit/discard callbacks.
   * A callback that was added while block effects re-ran eagerly detaches the branches that such a run
   * deselected (see `flush_queued_effects`). The teardowns it causes see the writes that applied in the
   * run's view, like they would have during the run: of the values that the current teardown context
   * reverts, the writes of the effects that ran before the one whose writes caused the run are restored.
   * Callbacks run untracked, because a batch can commit while an effect runs (e.g. one that calls `flushSync`)
   * @param {Map<(batch: Batch) => void, Map<Value, BatchValue> | null>} callbacks
   */
  #g(e) {
    Bt(() => {
      for (const [a, n] of e) {
        if (n === null) {
          a(this);
          continue;
        }
        var r = hr();
        for (const [i, l] of n)
          r.reverted_values.has(i) && r.reverted_values.set(i, l);
        try {
          a(this);
        } finally {
          Te = r.parent;
        }
      }
    }), e.clear();
  }
  settled() {
    return (this.#i ??= Ja()).promise;
  }
  static ensure() {
    if (ee === null) {
      const e = ee = new Lt();
      nr === null && !qt && Ot(() => {
        e.started || e.flush();
      });
    }
    return ee;
  }
  /**
   * Make this the current batch, and its view of the world the active one
   */
  activate() {
    ee = this, be = this, Ir !== this.id && (Ir = null);
    {
      he = Ze = null;
      return;
    }
  }
  /**
   * The record of `reaction` in this batch's view of the world, i.e. that of this batch
   * or of the (earlier) batches whose changes it includes, if any
   * @param {Reaction} reaction
   * @returns {BatchRecord | undefined}
   */
  get_record(e) {
    for (var r = this.records?.get(e), a = this.folded.length; r === void 0 && a--; )
      r = this.folded[a].records?.get(e);
    return r;
  }
  /**
   * @param {Value} signal
   * @param {number} status should be DIRTY or MAYBE_DIRTY
   * @param {Effect[] | null} [updated_during_traversal]
   * @returns {void}
   */
  mark(e, r, a = null) {
    var n = e.reactions;
    if (n !== null) {
      var i = n.length;
      if (Or += i, Or > 1e5 && pt === null && (pt = /* @__PURE__ */ new Set()), pt !== null) {
        if (pt.has(e)) return;
        pt.add(e);
      }
      for (var l = 0; l < i; l++) {
        var c = n[l], o = c.f, u = (o & 2048) === 0;
        if ((o & 131072) !== 0)
          this.is_fork || (u && Se(c, r), _r.add(
            /** @type {Effect} */
            c
          ));
        else if ((o & 2) !== 0) {
          u && Se(c, r);
          var d = (
            /** @type {Derived} */
            c
          );
          Ze?.delete(d), this.mark(d, 4096, a);
        } else if (u) {
          var v = (
            /** @type {Effect} */
            c
          );
          (o & 16) !== 0 && ut !== null && (Se(v, r), ut.add(v)), a !== null ? (Se(v, r), a.push(v)) : this.schedule(v, r);
        }
      }
    }
  }
  /**
   * Schedule `effect` to be (re-)validated when this batch is processed. Its status only applies right
   * away if this is the batch that the current flush processes (next), or if a reaction is running (which
   * may have read what changed). Otherwise, whether an effect is dirty depends on this batch's view of the
   * world, so other batches (which may be processed first) mustn't see it: it is kept with this batch until
   * it is processed, and then checked against the exact versions of its dependencies (i.e. MAYBE_DIRTY)
   * @param {Effect} effect
   * @param {number} status DIRTY or MAYBE_DIRTY
   */
  schedule(e, r) {
    if (Xr = e, be !== null && be !== this && e !== ie) {
      this.#f(
        e,
        (e.f & 2097152) !== 0 ? r : 4096
      );
      return;
    }
    if (nr !== this && ie === null) {
      if (this.prev !== null || this.next !== null || this.is_fork) {
        this.#f(e, 4096);
        return;
      }
      r = 4096;
    }
    this.#m(e, r);
  }
  /**
   * @param {Effect} effect
   * @param {number} status
   */
  #m(e, r) {
    (e.f & 2048) === 0 && Se(e, r), this.#n.push(e);
  }
  /** @param {boolean} commit whether the effects' runs become global state */
  #b(e = !1) {
    var r = this.records;
    if (r !== null) {
      this.records = null;
      for (const [n, i] of r) {
        if ((n.f & 16386) === 0) {
          var a = (n.f & 4194304) !== 0 && Qr(i) && !Qr(n);
          if (e && !a && (An(n, i), (n.f & 4194304) !== 0))
            for (let l = Fe; l !== null; l = l.next)
              l !== this && !l.records?.has(n) && l.async_deriveds.get(
                /** @type {Effect} */
                n
              )?.reject(Dt);
          vl(n);
        }
        br(n, i);
      }
    }
  }
  /**
   * A batch that committed while work inside a pending boundary was in flight stays linked, so that the results
   * arrive in it. Its writes are the real world now, part of every other batch's view, so it comes first from now
   * on: This ensures logic about who sees what values in intersects/merge/etc work correctly.
   */
  #R() {
    var e = (
      /** @type {Batch} */
      this.prev
    ), r = (
      /** @type {Batch} */
      Fe
    );
    e.next = this.next, this.next === null ? wt = e : this.next.prev = e, this.prev = null, this.next = r, r.prev = Fe = this, this.id = r.id - 1;
  }
  #d() {
    if (this.linked) {
      var e = this.prev, r = this.next;
      e === null ? Fe = r : e.next = r, r === null ? wt = e : r.prev = e, this.linked = !1, this.#b();
    }
  }
}
let Wi = null;
function Zi(t) {
  var e = qt, r = be !== ee ? be : null;
  qt = !0;
  try {
    for (var a; ; ) {
      if (Oi(), ee === null)
        return (
          /** @type {T} */
          a
        );
      ee.flush();
    }
  } finally {
    qt = e, be = r;
  }
}
function Xi() {
  try {
    Ai();
  } catch (t) {
    jt(t, Xr);
  }
}
var lr = !1, Ft = null;
let ut = null, _t = null;
function Ji(t) {
  if ((t.f & 32772) !== 4) return !1;
  for (var e = t.b; e !== null; e = e.parent)
    if (e.is_pending)
      return e.defer_effect(t), !0;
  return !1;
}
function Ta(t, e = null) {
  var r = t.length;
  if (r === 0) return e;
  for (var a = 0; a < r; ) {
    var n = t[a++];
    if ((n.f & 24576) === 0 && // don't run if already marked for destruction in the next batch
    // (this can happen if an effect writes a value which e.g. makes an if block falsy)
    !ee?.is_skipped(n) && !Ji(n) && Ar(n)) {
      ut = /* @__PURE__ */ new Set();
      var i = Zt;
      if (Yt(n), n.edges === null && n.first === null && n.nodes === null && n.teardown === null && n.ac === null && hn(n), ut?.size > 0) {
        var l = Te;
        e !== null && hr(e);
        var c = _t;
        _t = new Map(e);
        try {
          for (const u of ut) {
            if ((u.f & 24576) !== 0 || ee?.is_skipped(u)) continue;
            const d = [u];
            let v = u.parent;
            for (; v !== null; )
              ut.has(v) && (ut.delete(v), d.push(v)), v = v.parent;
            for (let h = d.length - 1; h >= 0; h--) {
              const g = d[h];
              (g.f & 24576) !== 0 || ee?.is_skipped(g) || Yt(g);
            }
          }
        } finally {
          _t = c, ut?.clear(), Te = l;
        }
      }
      if (Zt !== i && ee !== null && Ft !== null)
        for (const u of Ft) {
          var o = ee.current.get(u);
          o !== void 0 && o.wv > i && (e ??= /* @__PURE__ */ new Map()).set(u, o);
        }
    }
    Ft?.clear();
  }
  return ut = null, e;
}
function Qi(t, e) {
  for (var r = t.next; r !== null && (r.is_fork || !r.current.has(e)); )
    r = r.next;
  return r;
}
function $i(t, e) {
  t.v = e.v, t.wv = e.wv, t.f = e.e ? t.f | 8388608 : t.f & -8388609, (t.f & 2) !== 0 && (t.f |= 67108864, tr(
    /** @type {Derived} */
    t
  ));
}
function el(t) {
  var e = he, r = Ze, a = be;
  he = Ze = be = null;
  try {
    t();
  } finally {
    he = e, Ze = r, be = a;
  }
}
function Jr(t, e = !1) {
  if (!(!e && (t.f & 32) !== 0 && (t.f & 1024) !== 0)) {
    Se(t, 1024);
    for (var r = t.first; r !== null; )
      Jr(r, e), r = r.next;
  }
}
function tl(t) {
  ve === null && (ie === null && Ci(), Ri()), at && ki();
}
function rl(t, e) {
  var r = e.last;
  r === null ? e.last = e.first = t : (r.next = t, t.prev = r, e.last = t);
}
function Et(t, e) {
  var r = ve;
  r !== null && (r.f & 8192) !== 0 && (t |= 8192);
  var a = {
    ctx: ze,
    deps: null,
    dv: null,
    edges: null,
    nodes: null,
    f: t | 2048 | 512,
    first: null,
    fn: e,
    last: null,
    next: null,
    parent: r,
    b: r && r.b,
    prev: null,
    teardown: null,
    wv: 0,
    ac: null,
    r: an
  }, n = a;
  if ((t & 4) !== 0)
    Gt !== null ? Gt.push(a) : Lt.ensure().schedule(a, 2048);
  else if (e !== null) {
    try {
      Yt(a);
    } catch (l) {
      throw dt(a), l;
    }
    n.edges === null && n.teardown === null && n.nodes === null && n.first === n.last && // either `null`, or a singular child
    (n.f & 524288) === 0 && (n = n.first, (t & 16) !== 0 && (t & 65536) !== 0 && n !== null && (n.f |= 65536));
  }
  if (n !== null && (n.parent = r, r !== null && rl(n, r), ie !== null && (ie.f & 2) !== 0 && (t & 64) === 0)) {
    var i = (
      /** @type {Derived} */
      ie
    );
    (i.effects ??= []).push(n);
  }
  return a;
}
function al() {
  return ie !== null && !Xe;
}
function Tr(t) {
  const e = Et(8, null);
  return Se(e, 1024), e.teardown = t, e;
}
function Ct(t) {
  tl();
  var e = (
    /** @type {Effect} */
    ve.f
  ), r = !ie && (e & 32) !== 0 && ze !== null && !ze.i;
  if (r) {
    var a = (
      /** @type {ComponentContext} */
      ze
    );
    (a.e ??= []).push(t);
  } else
    return fn(t);
}
function fn(t) {
  return Et(1048580, t);
}
function dn(t) {
  return Et(4, t);
}
function nl(t) {
  return Et(4718592, t);
}
function kr(t, e = 0) {
  return Et(8 | e, t);
}
function R(t, e = [], r = [], a = []) {
  Li(a, e, r, (n) => {
    Et(8, () => {
      t(...n.map(s));
    });
  });
}
function Rr(t, e = 0) {
  var r = Et(16 | e, t);
  return r;
}
function Pt(t) {
  return Et(524320, t);
}
function vn(t) {
  var e = t.teardown;
  if (e !== null) {
    const r = at, a = ua, n = Te, i = ie;
    Ra(!0), tt(null);
    try {
      e.call(null);
    } catch (l) {
      jt(l, t.parent);
    } finally {
      Ra(r, a), Zr(n), tt(i);
    }
  }
}
function sa(t, e = !1) {
  var r = t.first;
  for (t.first = t.last = null; r !== null; ) {
    _a(r);
    var a = r.next;
    (r.f & 64) !== 0 ? r.parent = null : dt(r, e), r = a;
  }
}
function il(t) {
  for (var e = t.first; e !== null; ) {
    var r = e.next;
    (e.f & 32) === 0 && dt(e), e = r;
  }
}
function dt(t, e = !0) {
  var r = !1;
  (e || (t.f & 262144) !== 0) && t.nodes !== null && t.nodes.end !== null && (_n(
    t.nodes.start,
    /** @type {TemplateNode} */
    t.nodes.end
  ), r = !0), t.f |= 33554432, sa(t, e && !r), ha(t);
  var a = t.nodes && t.nodes.t;
  if (a !== null)
    for (const i of a)
      i.stop();
  vn(t), t.f ^= 33554432, t.f |= 16384;
  var n = t.parent;
  n !== null && n.first !== null && hn(t), t.next = t.prev = t.teardown = t.ctx = t.deps = t.dv = t.edges = t.fn = t.nodes = t.ac = t.b = t.r = null;
}
function _n(t, e) {
  for (; t !== null; ) {
    var r = t === e ? null : /* @__PURE__ */ rr(t);
    Vn(
      /** @type {ChildNode} */
      t
    ), t = r;
  }
}
function hn(t) {
  var e = t.parent, r = t.prev, a = t.next;
  r !== null && (r.next = a), a !== null && (a.prev = r), e !== null && (e.first === t && (e.first = a), e.last === t && (e.last = r));
}
function oa(t, e, r = !0) {
  var a = [];
  t.f |= 256, gn(t, a, !0);
  var n = () => {
    r && dt(t), e && e();
  }, i = a.length;
  if (i > 0) {
    var l = Te, c = () => {
      if (!--i) {
        var u = Te;
        try {
          l && (l.derived_cache.clear(), Zr(l)), n();
        } finally {
          l && Zr(u);
        }
      }
    };
    for (var o of a)
      o.out(c);
  } else
    n();
}
function gn(t, e, r) {
  if ((t.f & 8192) === 0) {
    t.f ^= 8192;
    var a = t.nodes && t.nodes.t;
    if (a !== null)
      for (const c of a)
        (c.is_global || r) && e.push(c);
    for (var n = t.first; n !== null; ) {
      var i = n.next;
      if ((n.f & 64) === 0) {
        var l = (n.f & 65536) !== 0 || // If this is a branch effect without a block effect parent,
        // it means the parent block effect was pruned. In that case,
        // transparency information was transferred to the branch effect.
        (n.f & 32) !== 0 && (t.f & 16) !== 0;
        gn(n, e, l ? r : !1);
      }
      n = i;
    }
  }
}
function gr(t) {
  t.f &= -257, mn(t, !0);
}
function mn(t, e) {
  if ((t.f & 256) === 0 && (t.f & 8192) !== 0) {
    t.f ^= 8192, (t.f & 1024) === 0 && Lt.ensure().schedule(t, 4096);
    for (var r = t.first; r !== null; ) {
      var a = r.next, n = (r.f & 65536) !== 0 || (r.f & 32) !== 0;
      mn(r, n ? e : !1), r = a;
    }
    var i = t.nodes && t.nodes.t;
    if (i !== null)
      for (const l of i)
        (l.is_global || e) && l.in();
  }
}
function bn(t, e) {
  if (t.nodes)
    for (var r = t.nodes.start, a = t.nodes.end; r !== null; ) {
      var n = r === a ? null : /* @__PURE__ */ rr(r);
      mt(e, r), r = n;
    }
}
let ka = !1;
function ll() {
  ka || (ka = !0, ea(
    document,
    "reset",
    (t) => {
      Promise.resolve().then(() => {
        if (!t.defaultPrevented)
          for (
            const e of
            /**@type {HTMLFormElement} */
            t.target.elements
          )
            e[or]?.();
      });
    },
    // In the capture phase to guarantee we get noticed of it (no possibility of stopPropagation)
    { capture: !0 }
  ));
}
function ca(t) {
  var e = ie, r = ve;
  tt(null), ht(null);
  try {
    return t();
  } finally {
    tt(e), ht(r);
  }
}
function Cr(t, e, r, a = r) {
  t.addEventListener(e, () => ca(r));
  const n = (
    /** @type {any} */
    t[or]
  );
  n ? t[or] = () => {
    n(), a(!0);
  } : t[or] = () => a(!0), ll();
}
let at = !1, ua = 0;
function Ra(t, e = Zt) {
  at = t, ua = e;
}
let En = { v: void 0, wv: 0, e: !1, assigned: !1 }, ie = null, Xe = !1;
function tt(t) {
  ie = t;
}
let ve = null;
function ht(t) {
  ve = t;
}
let et = null;
function yn(t) {
  ie !== null && ((ie.f & 2097152) !== 0 || (ie.f & 2) !== 0) && (et ??= /* @__PURE__ */ new Set()).add(t);
}
let ye = null, Be = 0, Ue = null;
function sl(t) {
  Ue = t;
}
let Zt = 1, Tt = 0, Rt = Tt;
function Ca(t) {
  Rt = t;
}
function fa() {
  return ++Zt;
}
function wn(t) {
  return he === null ? (xr(t), t.wv) : (t.f & 2) !== 0 ? la(
    /** @type {Derived} */
    t
  ).wv : (he.get(t) ?? t).wv;
}
function mr(t, e) {
  if (t !== null) {
    for (var r = 0; r < e.length; r++)
      if (wn(t[r]) !== e[r]) return !1;
  }
  return !0;
}
function da(t, e, r = null) {
  if (t !== null)
    for (var a = 0; a < t.length; a++) {
      var n = t[a];
      if ((n.f & 2) === 0) {
        if (wn(n) > e) return !0;
        continue;
      }
      var i = (
        /** @type {Derived} */
        n
      );
      if (he === null ? xr(
        /** @type {Derived} */
        n
      ) : i = la(
        /** @type {Derived} */
        n
      ), i.wv > e) {
        var l = i === n ? (n.f & 67108864) !== 0 : !("dv" in i);
        if (l) return !0;
        if (r === null)
          r = /* @__PURE__ */ new Set();
        else if (r.has(i))
          continue;
        if (da(
          /** @type {DerivedRecord} */
          i.deps,
          e,
          r
        ))
          return !0;
        r.add(i);
      }
    }
  return !1;
}
function pn(t) {
  return (t.f & 4194320) !== 0 && be?.get_record(t) || t;
}
function Ar(t) {
  var e = t.f;
  if ((e & 6144) === 0)
    return !1;
  if ((e & 67108864) !== 0) {
    if (da(t.deps, t.wv)) return !0;
  } else {
    if ((e & 2048) !== 0)
      return !0;
    var r = pn(t), a = r.deps, n = r.dv;
    if (n === null) return !0;
    if (he === null)
      for (var i = 0, l = n.length; i < l; i++) {
        var c = (
          /** @type {Value[]} */
          a[i]
        );
        if (xr(c), c.wv !== n[i]) return !0;
      }
    else if (!mr(a, n))
      return !0;
  }
  return (e & 512) !== 0 && Se(t, 1024), !1;
}
function xn(t, e, r = !0) {
  var a = t.reactions;
  if (a !== null && !(et !== null && et.has(t)))
    for (var n = 0; n < a.length; n++) {
      var i = a[n];
      (i.f & 2) !== 0 ? xn(
        /** @type {Derived} */
        i,
        e,
        !1
      ) : e === i && ee.schedule(
        /** @type {Effect} */
        i,
        r ? 2048 : 4096
      );
    }
}
let Me = null;
function gt(t) {
  t && ca(() => t.abort(Kr));
}
function br(t, e, r = !1) {
  if (e?.ac) {
    for (var a = Fe; a !== null; a = a.next)
      if (a.records?.get(t) === e && !(r && (a === be || va(ee, a))))
        return;
    gt(e.ac), e.ac = null;
  }
}
function ol(t, e) {
  var r = ee, a = (e & 2) !== 0;
  if (!(a && at)) {
    var n = r === null || !r.is_fork;
    br(t, be?.records?.get(t), !0), (a ? he === null || n && Qr(t) : n) && gt(t.ac);
    for (var i = Fe; i !== null; i = i.next)
      va(r, i) && br(t, i.records?.get(t), !0);
  }
}
function Tn(t) {
  gt(t.ac), t.ac = Me;
}
function Qr({ deps: t, dv: e }) {
  return e === null || e.some((r, a) => (
    /** @type {Value[]} */
    t[a].wv !== r
  ));
}
function va(t, e) {
  return t !== null && !t.is_fork && !e.is_fork && e.id < t.id && (he === null || e.previous.size === 0 || t.folded.includes(e));
}
function _a(t) {
  if ((t.f & 134217728) === 0) return !1;
  t.f ^= 134217728, gt(t.ac), t.ac = null;
  for (var e = Fe; e !== null; e = e.next) {
    var r = e.records?.get(t);
    r?.ac && (gt(r.ac), r.ac = null);
  }
  return !0;
}
function cl(t) {
  return (t & 4194304) === 0 && (t & 32784) !== 32784 ? !1 : be !== null && be === ee;
}
function kn(t) {
  const e = ee;
  var r = ye, a = Be, n = Ue, i = ie, l = et, c = ze, o = Xe, u = Rt, d = t.f;
  ye = /** @type {null | Value[]} */
  null, Be = 0, Ue = null, ie = (d & 96) === 0 ? t : null, et = null, vr(t.ctx), Xe = !1, Rt = ++Tt;
  var v = Me;
  Me = null, (d & 134217728) !== 0 && ol(t, d);
  try {
    t.f |= 2097152;
    var h = (
      /** @type {Function} */
      t.fn
    ), g = h();
    if (t.f |= 32768, Aa(t, d, g, !1), $a() && Ue !== null && !Xe && // bail out if the effect didn't read anything
    (ye !== null || Be > 0) && (t.f & 6146) === 0)
      for (var f = 0; f < /** @type {Source[]} */
      Ue.length; f++)
        xn(
          Ue[f],
          /** @type {Effect} */
          t
        );
    if (i !== null && i !== t) {
      if (Tt++, i.deps !== null)
        for (let C = 0; C < a; C += 1)
          i.deps[C].rv = Tt;
      if (r !== null)
        for (const C of r)
          C.rv = Tt;
      Ue !== null && (n === null ? n = Ue : n.push(.../** @type {Source[]} */
      Ue));
    }
    return g;
  } catch (C) {
    var _ = C;
    try {
      _ = xi(C);
    } finally {
      Aa(t, d, _, _ === C);
    }
    return _;
  } finally {
    var m = (
      /** @type {AbortController | null} */
      Me?.signal
    );
    e !== null && m !== void 0 && m.addEventListener("abort", () => {
      if (ee !== null) {
        const C = It(e);
        C !== ee && C.linked && !C.is_fork && ee.merge_requests.add(C);
      }
    }), t.f ^= 2097152, ye = r, Be = a, Ue = n, ie = i, et = l, vr(c), Xe = o, Rt = u, Me = v;
  }
}
function Aa(t, e, r, a) {
  var n = t.deps, i = Be + (ye === null ? 0 : ye.length), l = t.dv;
  if ((t.f & 16384) !== 0) {
    gt(Me);
    return;
  }
  if (Me !== null && (t.f & 134217728) === 0 && (gt(Me), Me = null), (e & 2) !== 0 && at) {
    for (var c = 0, o = 0; o < i; o++) {
      var u = o < Be ? (
        /** @type {Value[]} */
        n[o]
      ) : (
        /** @type {Value[]} */
        ye[o - Be]
      );
      c = Math.max(c, Mn(u));
    }
    En = { v: r, wv: c, e: a, assigned: (e & 67108864) !== 0 };
    return;
  }
  if ((e & 2) !== 0 && he === null && Fe !== null && Fe.next !== null && Cn(
    /** @type {Derived} */
    t,
    e
  ), ye === null && he === null && l !== null && i === n?.length && t.edges === n && (e & 4194320) === 0) {
    for (var d = 0; d < i; d++) l[d] = n[d].wv;
    l.length !== i && (l.length = i), (e & 2) !== 0 && Rn(
      /** @type {Derived} */
      t,
      r,
      a
    ), (t.ac || Me) && Tn(t);
    return;
  }
  ul(t, e, i, r, a);
}
function Rn(t, e, r) {
  var a = t.f & -67108865;
  (r || (a & 8388608) !== 0 || !t.equals(e)) && (t.v = e, t.wv = fa(), a = r ? a | 8388608 : a & -8388609), t.f = a, tr(t);
}
function ul(t, e, r, a, n) {
  var i = cl(e);
  if (he !== null && (e & 2) !== 0) {
    var l = he.get(
      /** @type {Derived} */
      t
    );
    l !== void 0 && l.wv !== /** @type {Derived} */
    t.wv && (i = !0);
  }
  var c = t.deps, o = c;
  (ye !== null || Be !== c?.length) && (o = Be === 0 ? ye : (
    /** @type {Value[]} */
    c.slice(0, Be).concat(ye ?? [])
  ));
  for (var u = !i && he === null && t.dv !== null ? t.dv : [], d = 0; d < r; d++) {
    var v = (
      /** @type {Value[]} */
      o[d]
    );
    u[d] = fl(v), he !== null && (e & 2) !== 0 && (u[d] !== v.wv || (v.f & 1026) === 2) && (i = !0);
  }
  u.length !== r && (u.length = r), !i && he !== null && (e & 2) !== 0 && Cn(
    /** @type {Derived} */
    t,
    e
  );
  var h = i || Sn(t), g = al() && (t.f & 512) !== 0, f = t.edges;
  if (h && f !== null) {
    if (ye !== null) {
      t.edges = f = f.slice();
      for (v of ye)
        Vt.call(f, v) || (f.push(v), g && (v.reactions ??= []).push(t));
    }
  } else {
    if (f === c) {
      if (f !== null)
        for (d = Be; d < f.length; d++) Er(t, f[d]);
      if (g && ye !== null)
        for (v of ye) (v.reactions ??= []).push(t);
    } else {
      var _ = new Set(o);
      for (
        v of
        /** @type {Value[]} */
        f
      )
        _.delete(v) || Er(t, v);
      if (g)
        for (v of _) (v.reactions ??= []).push(t);
    }
    t.edges = o;
  }
  if (i) {
    var m = (
      /** @type {Batch} */
      be
    );
    (m.records ??= /* @__PURE__ */ new Map()).set(
      t,
      (e & 2) !== 0 ? {
        deps: o,
        dv: u,
        v: a,
        e: n,
        wv: dl(
          /** @type {Derived} */
          t,
          m,
          a,
          n
        ),
        ac: Me
      } : { deps: o, dv: u, ac: Me }
    );
  } else
    t.deps = o, t.dv = u, (t.ac || Me) && Tn(t), (e & 2) !== 0 && (Rn(
      /** @type {Derived} */
      t,
      a,
      n
    ), be?.records?.delete(t));
}
function Cn(t, e) {
  var r = t.dv;
  if (
    // no valid run, or one that doesn't depend on anything — which is only run again if it was invalidated
    !(r === null || r.length === 0 || // an assigned value isn't a run, see `get_view`
    (e & 67108864) !== 0)
  ) {
    for (var a, n = t.ac, i = n !== null && ee !== null && ee.is_fork && !n.signal.aborted, l = Fe; l !== null; l = l.next)
      l !== be && !l.records?.has(t) && // otherwise, the run's signal was aborted when the derived ran again, or is about to be (see `set_global_signal`)
      (n === null || i || va(ee, l)) && (a ??= {
        deps: t.deps,
        dv: r.slice(),
        v: t.v,
        wv: t.wv,
        e: (e & 8388608) !== 0
      }, (l.records ??= /* @__PURE__ */ new Map()).set(t, a));
    i && a !== void 0 && (a.ac = n, t.ac = null);
  }
}
function fl(t) {
  if (he === null) return t.wv;
  if ((t.f & 2) !== 0) {
    var e = (
      /** @type {Map<Derived, Derived | DerivedRecord | BatchValue>} */
      Ze
    );
    return e.get(
      /** @type {Derived} */
      t
    )?.wv ?? -1;
  }
  return (he.get(t) ?? t).wv;
}
function dl(t, e, r, a) {
  if (!a) {
    var n = (
      /** @type {DerivedRecord | undefined} */
      e.get_record(t)
    );
    if (n !== void 0 && !n.e && t.equals.call(n, r))
      return n.wv;
    if ((t.f & 8388608) === 0 && t.equals(r)) return t.wv;
  }
  return fa();
}
function An(t, e) {
  if (t.deps = e.deps, t.dv = (t.f & 2) !== 0 ? e.dv.slice() : e.dv, (t.f & 2) !== 0) {
    var r = (
      /** @type {Derived} */
      t
    );
    r.v = e.v, r.wv = /** @type {number} */
    e.wv, r.f = (e.e ? r.f | 8388608 : r.f & -8388609) & -67108865, tr(r);
  }
  gt(t.ac), t.ac = e.ac ?? null, e.ac = null;
}
function Sn(t) {
  for (var e = Fe; e !== null; e = e.next)
    if (e.records?.has(t)) return !0;
  return !1;
}
function vl(t) {
  var e = t.edges, r = t.deps;
  if (!(e === r || Sn(t))) {
    for (
      var a of
      /** @type {Value[]} */
      e
    )
      (r === null || !Vt.call(r, a)) && Er(t, a);
    t.edges = r;
  }
}
function Dn(t, e) {
  var r = t.reactions ??= [];
  Vt.call(r, e) || r.push(e);
}
function Er(t, e) {
  let r = e.reactions;
  if (r !== null) {
    var a = mi.call(r, t);
    if (a !== -1) {
      var n = r.length - 1;
      n === 0 ? r = e.reactions = null : (r[a] = r[n], r.pop());
    }
  }
  if (r === null && (e.f & 2) !== 0 && // Destroying a child effect while updating a parent effect can cause a dependency to appear
  // to be unused, when in fact it is used by the currently-updating parent. Checking `new_deps`
  // allows us to skip the expensive work of disconnecting and immediately reconnecting it
  (ye === null || !Vt.call(ye, e))) {
    var i = (
      /** @type {Derived} */
      e
    );
    if ((i.f & 512) !== 0 && (i.f ^= 512, Ze?.delete(i)), i.v !== xe && tr(i), _a(i)) {
      Se(i, 2048), i.dv = null;
      for (var l = Fe; l !== null; l = l.next) l.records?.delete(i);
      Ze?.delete(i);
    }
    Ui(i), ha(i);
  }
}
function ha(t) {
  var e = t.edges;
  if (e !== null)
    for (var r = 0; r < e.length; r++)
      Er(t, e[r]);
}
function Yt(t) {
  var e = t.f;
  if ((e & 16384) === 0) {
    Se(t, 1024);
    var r = ve;
    ve = t;
    try {
      (e & 16777232) !== 0 ? il(t) : sa(t), vn(t);
      var a = kn(t);
      t.teardown = typeof a == "function" ? a : null, t.wv = Zt;
      var n;
      Wa && Mi && (t.f & 2048) !== 0 && t.edges;
    } finally {
      ve = r;
    }
  }
}
async function _l() {
  await Promise.resolve(), Zi();
}
function s(t) {
  var e = t.f, r = (e & 2) !== 0, a = null;
  if (ie !== null && !Xe) {
    var n = ve !== null && (ve.f & 16384) !== 0;
    if (!n && (et === null || !et.has(t))) {
      var i = ie.deps;
      if ((ie.f & 2097152) !== 0)
        t.rv < Tt && (t.rv = Tt, ye === null && i !== null && i[Be] === t ? Be++ : ye === null ? ye = [t] : ye.push(t));
      else {
        a = ie;
        var l = ie.edges;
        (l === null || !Vt.call(l, t)) && (ie.edges = l === null ? [t] : [...l, t]), Dn(t, ie);
      }
    }
  }
  if (at) {
    var c = Fn(t);
    if (c !== void 0) {
      if (c.e) throw c.v;
      return c.v;
    }
  }
  var o;
  if (r) {
    var u = (
      /** @type {Derived} */
      t
    ), d = (u.f & 512) === 0 && !Xe && ie !== null && (ie.f & 512) !== 0, v = (u.f & 32768) === 0;
    d && (u.f |= 512), he !== null ? o = la(u) : xr(u), d && !v && (on(u), Nn(u));
  } else he !== null && (o = he.get(t));
  if (a !== null && hl(a, t, o === void 0 ? t.wv : o.wv), o !== void 0 && o !== t) {
    if (o.e) throw o.v;
    return o.v;
  }
  if ((t.f & 8388608) !== 0)
    throw t.v;
  return t.v;
}
function hl(t, e, r) {
  var a = pn(t), n = a.deps;
  a.dv !== null && (n === null || !Vt.call(n, e)) && (a.deps = n === null ? [e] : [...n, e], a.dv.push(r));
}
function Nn(t) {
  if (t.f |= 512, t.edges !== null)
    for (const e of t.edges)
      Dn(e, t), (e.f & 2) !== 0 && (e.f & 512) === 0 && (on(
        /** @type {Derived} */
        e
      ), Nn(
        /** @type {Derived} */
        e
      ));
}
function Fn(t) {
  var e = t.wv > ua ? void 0 : Te?.reverted_values.get(t);
  if ((t.f & 2) === 0) return e;
  var r = (
    /** @type {Derived} */
    t
  ), a = (Te ?? hr()).derived_cache, n = a.get(r);
  if (n !== void 0) return n;
  var i = e ?? he?.get(r), l = i === void 0 ? (r.f & 67108864) !== 0 : i.assigned, c = i === void 0 && !l ? r.dv : null, o = r.deps ?? [], u = l || c !== null, d = c?.length ?? o.length;
  i ??= {
    v: r.v,
    wv: r.wv,
    e: (r.f & 8388608) !== 0,
    assigned: (r.f & 67108864) !== 0
  };
  for (var v = 0; u && v < d; v++) {
    var h = Mn(o[v]);
    u = c === null ? h <= i.wv : h === c[v];
  }
  return u ? n = i : (pr(r), n = En, i.wv < n.wv && !i.e && !n.e && r.equals.call(i, n.v) && (n.wv = i.wv)), a.set(r, n), n;
}
function Mn(t) {
  return (Fn(t) ?? he?.get(t) ?? t).wv;
}
function Bt(t) {
  var e = Xe;
  try {
    return Xe = !0, t();
  } finally {
    Xe = e;
  }
}
function $e(t) {
  if (typeof t != "object" || t === null || kt in t || Ua in t)
    return t;
  const e = Xa(t);
  if (e !== Ei && e !== yi)
    return t;
  var r = /* @__PURE__ */ new Map(), a = wr(t), n = /* @__PURE__ */ ue(0), i = Rt, l = (c) => {
    if (Rt === i)
      return c();
    var o = ie, u = Rt;
    tt(null), Ca(i);
    var d = c();
    return tt(o), Ca(u), d;
  };
  return a && r.set("length", /* @__PURE__ */ ue(
    /** @type {any[]} */
    t.length
  )), new Proxy(
    /** @type {any} */
    t,
    {
      defineProperty(c, o, u) {
        (!("value" in u) || u.configurable === !1 || u.enumerable === !1 || u.writable === !1) && Di(), cr(n);
        var d = r.get(o);
        return d === void 0 ? l(() => {
          var v = /* @__PURE__ */ ue(u.value);
          return r.set(o, v), v;
        }) : vt(d, u.value, !0), !0;
      },
      deleteProperty(c, o) {
        cr(n);
        var u = r.get(o);
        if (u === void 0) {
          if (o in c) {
            const d = l(() => /* @__PURE__ */ ue(xe));
            r.set(o, d), Mr(n);
          }
        } else
          vt(u, xe), Mr(n);
        return !0;
      },
      get(c, o, u) {
        if (o === kt)
          return t;
        var d = r.get(o), v = o in c;
        if (d === void 0 && (!v || Nt(c, o)?.writable) && (d = l(() => {
          var g = $e(v ? c[o] : xe), f = /* @__PURE__ */ ue(g);
          return f;
        }), r.set(o, d)), d !== void 0) {
          var h = s(d);
          return h === xe ? void 0 : h;
        }
        return Reflect.get(c, o, u);
      },
      getOwnPropertyDescriptor(c, o) {
        this.has?.(c, o);
        var u = Reflect.getOwnPropertyDescriptor(c, o), d = r.get(o);
        if (d !== void 0) {
          var v = s(d);
          if (v === xe)
            return;
          if (u && "value" in u)
            u.value = v;
          else
            return {
              enumerable: !0,
              configurable: !0,
              value: v,
              writable: !0
            };
        }
        return u;
      },
      has(c, o) {
        if (o === kt)
          return !0;
        var u = r.get(o), d = u !== void 0 && u.v !== xe || Reflect.has(c, o);
        if (u !== void 0 || (ve !== null || ie !== null) && (!d || Nt(c, o)?.writable)) {
          u === void 0 && (u = l(() => {
            var h = d ? $e(c[o]) : xe, g = /* @__PURE__ */ ue(h);
            return g;
          }), r.set(o, u));
          var v = s(u);
          if (v === xe)
            return !1;
        }
        return d;
      },
      set(c, o, u, d) {
        cr(n);
        var v = r.get(o), h = o in c;
        if (a && o === "length")
          for (var g = u; g < /** @type {Source<number>} */
          v.v; g += 1) {
            var f = r.get(g + "");
            f !== void 0 ? vt(f, xe) : g in c && (f = l(() => /* @__PURE__ */ ue(xe)), r.set(g + "", f));
          }
        if (v === void 0)
          (!h || Nt(c, o)?.writable) && (v = l(() => /* @__PURE__ */ ue(void 0)), vt(v, $e(u)), r.set(o, v));
        else {
          h = v.v !== xe;
          var _ = l(() => $e(u));
          vt(v, _);
        }
        var m = Reflect.getOwnPropertyDescriptor(c, o);
        if (m?.set && m.set.call(d, u), !h) {
          if (a && typeof o == "string") {
            var C = (
              /** @type {Source<number>} */
              r.get("length")
            ), T = Number(o);
            Number.isInteger(T) && T >= C.v && vt(C, T + 1);
          }
          Mr(n);
        }
        return !0;
      },
      ownKeys(c) {
        s(n);
        var o = Reflect.ownKeys(c).filter((v) => {
          var h = r.get(v);
          return h === void 0 || h.v !== xe;
        });
        for (var [u, d] of r)
          d.v !== xe && !(u in c) && o.push(u);
        return o;
      },
      setPrototypeOf() {
        Ni();
      }
    }
  );
}
function Sa(t) {
  try {
    if (t !== null && typeof t == "object" && kt in t)
      return t[kt];
  } catch {
  }
  return t;
}
function ga(t, e) {
  return Object.is(Sa(t), Sa(e));
}
var rt, On, In, Ln;
function gl() {
  if (rt === void 0) {
    rt = window, On = /Firefox/.test(navigator.userAgent);
    var t = Element.prototype, e = Node.prototype, r = Text.prototype;
    In = Nt(e, "firstChild").get, Ln = Nt(e, "nextSibling").get, pa(t) && (t[qr] = void 0, t[qa] = null, t[Gr] = void 0, t.__e = void 0), pa(r) && (r[jr] = void 0);
  }
}
function ml(t) {
  return document.createTextNode(t);
}
function Xt() {
  return document.createTextNode("");
}
// @__NO_SIDE_EFFECTS__
function Oe(t) {
  return (
    /** @type {TemplateNode | null} */
    In.call(t)
  );
}
// @__NO_SIDE_EFFECTS__
function rr(t) {
  return (
    /** @type {TemplateNode | null} */
    Ln.call(t)
  );
}
function w(t, e) {
  return /* @__PURE__ */ Oe(t);
}
function de(t, e = !1) {
  {
    var r = /* @__PURE__ */ Oe(t);
    return yl(r) && Bn(r) === "" ? /* @__PURE__ */ rr(r) : r;
  }
}
function H(t, e = !1) {
  return /* @__PURE__ */ Oe(t);
}
function y(t, e = 1, r = !1) {
  let a = t;
  for (; e--; )
    a = /** @type {TemplateNode} */
    /* @__PURE__ */ rr(a);
  return a;
}
function bl(t) {
  t.textContent = "";
}
function Pn() {
  if (_t === null) return !1;
  var t = (
    /** @type {Effect} */
    ve.f
  );
  return (t & 32768) !== 0;
}
function Yn(t, e, r) {
  return e == null || e === Ka ? (
    /** @type {T extends keyof HTMLElementTagNameMap ? HTMLElementTagNameMap[T] : Element} */
    r ? document.createElement(t, { is: r }) : document.createElement(t)
  ) : (
    /** @type {T extends keyof HTMLElementTagNameMap ? HTMLElementTagNameMap[T] : Element} */
    r ? document.createElementNS(e, t, { is: r }) : document.createElementNS(e, t)
  );
}
function Jt() {
  return document.createDocumentFragment();
}
function El(t = "") {
  return document.createComment(t);
}
function ma(t, e, r = "") {
  if (e.startsWith("xlink:")) {
    t.setAttributeNS("http://www.w3.org/1999/xlink", e, r);
    return;
  }
  return t.setAttribute(e, r);
}
function yl(t) {
  return t instanceof Comment;
}
function ba(t) {
  return t.nodeName;
}
function Qt(t) {
  return (
    /** @type {TemplateNode | null} */
    t.lastChild
  );
}
function wl(t) {
  return (
    /** @type {TemplateNode | null} */
    t.parentNode
  );
}
function mt(t, e) {
  return t.appendChild(e);
}
function $t(t, e) {
  t.before(e);
}
function Vn(t) {
  t.remove();
}
function pl(t, e) {
  t.nodeValue = e;
}
function Bn(t) {
  return t.nodeValue;
}
function xl(t, e) {
  t.value = e ?? "";
}
function Tl(t, e) {
  t.checked = e;
}
function kl(t, e) {
  return t.getAttribute(e);
}
function Sr(t, e) {
  t.removeAttribute(e);
}
function Rl(t, e) {
  return t.hasAttribute(e);
}
function $r(t, e) {
  t.innerHTML = e;
}
function zn(t, e) {
  return t.cloneNode(e);
}
function Cl(t, e) {
  return document.importNode(t, e);
}
function ea(t, e, r, a) {
  t.addEventListener(e, r, a);
}
function Al(t, e, r, a) {
  t.removeEventListener(e, r, a);
}
function Sl(t, e) {
  t.style.cssText = e;
}
function Dl(t, e, r) {
  t.classList.toggle(e, r);
}
gl();
const Nl = "5";
typeof window < "u" && ((globalThis.__svelte ??= {}).v ??= /* @__PURE__ */ new Set()).add(Nl);
const Ht = /* @__PURE__ */ Symbol("events"), fr = /* @__PURE__ */ Symbol("propagation stopped at"), Fl = /* @__PURE__ */ new Set(), Ml = /* @__PURE__ */ new Set();
function Ol(t, e, r, a = {}) {
  function n(...i) {
    var l = (
      /** @type {Event} */
      i[0]
    );
    if (a.capture || Il.call(e, l), a.capture || l[fr] !== e)
      return ca(() => r?.call(this, l));
  }
  return t.startsWith("pointer") || t.startsWith("touch") || t === "wheel" ? (n.__removed = !1, Ot(() => {
    n.__removed || ea(e, t, n, a);
  })) : ea(e, t, n, a), n;
}
function Je(t, e, r, a, n) {
  var i = { capture: a, passive: n }, l = Ol(t, e, r, i);
  // if there's a renderer we will never add to body, window or document.
  (e === document.body || // @ts-ignore
  e === window || // @ts-ignore
  e === document || // Firefox has quirky behavior, it can happen that we still get "canplay" events when the element is already removed
  e instanceof HTMLMediaElement) && Tr(() => {
    l.__removed = !0, Al(e, t, l, i);
  });
}
function J(t, e, r) {
  (e[Ht] ??= {})[t] = r;
}
function me(t) {
  for (var e = 0; e < t.length; e++)
    Fl.add(t[e]);
  for (var r of Ml)
    r(t);
}
let Lr = null, Pr = !1;
function Il(t) {
  var e = this, r = t.cancelBubble;
  if (!(r && t[fr] === e)) {
    r || delete t[fr];
    var a = (
      /** @type {Node} */
      e.ownerDocument
    ), n = t.type, i = t.composedPath?.() || [], l = (
      /** @type {null | Element} */
      i[0] || t.target
    );
    Lr = t, Pr || (Pr = !0, setTimeout(() => {
      Pr = !1, Lr = null;
    }));
    var c = 0, o = Lr === t && t[Ht];
    if (o) {
      var u = i.indexOf(o);
      if (u !== -1 && (e === document || e === /** @type {any} */
      window)) {
        t[Ht] = e;
        return;
      }
      var d = i.indexOf(e);
      if (d === -1)
        return;
      u <= d && (c = u);
    }
    if (l = /** @type {Element} */
    i[c] || t.target, l !== e) {
      Za(t, "currentTarget", {
        configurable: !0,
        get() {
          return l || a;
        }
      });
      var v = ie, h = ve;
      tt(null), ht(null);
      try {
        for (var g, f = []; l !== null && l !== e; ) {
          try {
            var _ = l[Ht]?.[n];
            _ != null && (!/** @type {any} */
            l.disabled || // DOM could've been updated already by the time this is reached, so we check this as well
            // -> the target could not have been disabled because it emits the event in the first place
            t.target === l) && _.call(l, t);
          } catch (m) {
            g ? f.push(m) : g = m;
          }
          if (t.cancelBubble) {
            r || (t[fr] = e);
            break;
          }
          c++, l = c < i.length ? (
            /** @type {Element} */
            i[c]
          ) : null;
        }
        if (g) {
          for (let m of f)
            queueMicrotask(() => {
              throw m;
            });
          throw g;
        }
      } finally {
        t[Ht] = e, delete t.currentTarget, tt(v), ht(h);
      }
    }
  }
}
const Ll = (
  // We gotta write it like this because after downleveling the pure comment may end up in the wrong location
  globalThis?.window?.trustedTypes && /* @__PURE__ */ globalThis.window.trustedTypes.createPolicy("svelte-trusted-html", {
    /** @param {string} html */
    createHTML: (t) => t
  })
);
function Pl(t) {
  return (
    /** @type {string} */
    Ll?.createHTML(t) ?? t
  );
}
function Hn(t) {
  var e = Yn("template");
  return $r(e, Pl(t.replaceAll("<!>", "<!---->"))), e.content;
}
function bt(t, e) {
  var r = (
    /** @type {Effect} */
    ve
  );
  r.nodes === null && (r.nodes = { start: t, end: e, a: null, t: null });
}
// @__NO_SIDE_EFFECTS__
function x(t, e) {
  var r = (e & ja) !== 0, a = (e & fi) !== 0, n, i = !t.startsWith("<!>");
  return () => {
    n === void 0 && (n = Hn(i ? t : "<!>" + t), r || (n = /** @type {TemplateNode} */
    /* @__PURE__ */ Oe(n)));
    var l = (
      /** @type {TemplateNode} */
      a || On ? Cl(n, !0) : zn(n, !0)
    );
    if (r) {
      var c = (
        /** @type {TemplateNode} */
        /* @__PURE__ */ Oe(l)
      ), o = (
        /** @type {TemplateNode} */
        Qt(l)
      );
      bt(c, o);
    } else
      bt(l, l);
    return l;
  };
}
// @__NO_SIDE_EFFECTS__
function Yl(t, e, r = "svg") {
  var a = !t.startsWith("<!>"), n = (e & ja) !== 0, i = `<${r}>${a ? t : "<!>" + t}</${r}>`, l;
  return () => {
    if (!l) {
      var c = (
        /** @type {DocumentFragment} */
        Hn(i)
      ), o = (
        /** @type {Element} */
        /* @__PURE__ */ Oe(c)
      );
      if (n)
        for (l = Jt(); /* @__PURE__ */ Oe(o); )
          mt(
            l,
            /** @type {TemplateNode} */
            /* @__PURE__ */ Oe(o)
          );
      else
        l = /** @type {Element} */
        /* @__PURE__ */ Oe(o);
    }
    var u = (
      /** @type {TemplateNode} */
      zn(l, !0)
    );
    if (n) {
      var d = (
        /** @type {TemplateNode} */
        /* @__PURE__ */ Oe(u)
      ), v = (
        /** @type {TemplateNode} */
        Qt(u)
      );
      bt(d, v);
    } else
      bt(u, u);
    return u;
  };
}
// @__NO_SIDE_EFFECTS__
function nt(t, e) {
  return /* @__PURE__ */ Yl(t, e, "svg");
}
function ft(t = "") {
  {
    var e = ml(t + "");
    return bt(e, e), e;
  }
}
function Ce() {
  var t = Jt(), e = El(""), r = Xt();
  return mt(t, e), mt(t, r), bt(e, r), t;
}
function b(t, e) {
  t !== null && $t(
    t,
    /** @type {Node} */
    e
  );
}
function O(t, e) {
  var r = e == null ? "" : typeof e == "object" ? `${e}` : e;
  r !== /** @type {any} */
  (t[jr] ??= Bn(t)) && (t[jr] = r, pl(t, `${r}`));
}
class Un {
  /** @type {TemplateNode} */
  anchor;
  /** @type {Map<Batch, Key>} */
  #t = /* @__PURE__ */ new Map();
  /**
   * Map of keys to effects that are currently rendered in the DOM.
   * These effects are visible and actively part of the document tree.
   * Example:
   * ```
   * {#if condition}
   * 	foo
   * {:else}
   * 	bar
   * {/if}
   * ```
   * Can result in the entries `true->Effect` and `false->Effect`
   * @type {Map<Key, Effect>}
   */
  #r = /* @__PURE__ */ new Map();
  /**
   * Similar to #onscreen with respect to the keys, but contains branches that are not yet
   * in the DOM, because their insertion is deferred.
   * @type {Map<Key, Branch>}
   */
  #e = /* @__PURE__ */ new Map();
  /**
   * Keys of effects that are currently outroing
   * @type {Set<Key>}
   */
  #i = /* @__PURE__ */ new Set();
  /**
   * Whether to pause (i.e. outro) on change, or destroy immediately.
   * This is necessary for `<svelte:element>`
   */
  #a = !0;
  /**
   * The renderer that was active when this BranchManager was created.
   * Needed so that #commit can push the correct renderer when doing DOM operations
   * outside of an effect context (e.g. as a batch commit callback).
   * @type {Renderer | null}
   */
  #n = null;
  /**
   * @param {TemplateNode} anchor
   * @param {boolean} transition
   */
  constructor(e, r = !0) {
    this.anchor = e, this.#a = r, this.#n = an;
  }
  /**
   * @param {Batch} batch
   */
  #l = (e) => {
    if (this.#t.has(e)) {
      var r = (
        /** @type {Key} */
        this.#t.get(e)
      ), a = this.#r.get(r);
      if (a)
        gr(a), this.#i.delete(r);
      else {
        var n = this.#e.get(r);
        n && (gr(n.effect), this.#r.set(r, n.effect), this.#e.delete(r), Vn(
          /** @type {ChildNode} */
          Qt(n.fragment)
        ), $t(this.anchor, n.fragment), a = n.effect, a.f &= -33554433);
      }
      this.#s(e);
      for (const [i, l] of this.#r) {
        if (i === r || this.#i.has(i)) continue;
        const c = () => {
          if (Array.from(this.#t.values()).includes(i)) {
            var u = Jt();
            bn(l, u), mt(u, Xt()), this.#e.set(i, { effect: l, fragment: u });
          } else
            dt(l);
          this.#i.delete(i), this.#r.delete(i);
        };
        this.#a || !a ? (this.#i.add(i), oa(l, c, !1)) : c();
      }
    }
  };
  /**
   * @param {Batch} batch
   */
  #s = (e) => {
    for (const a of this.#t.keys())
      (a === e || !a.linked) && this.#t.delete(a);
    const r = Array.from(this.#t.values());
    for (const [a, n] of this.#e)
      r.includes(a) || (dt(n.effect), this.#e.delete(a));
  };
  /**
   *
   * @param {any} key
   * @param {null | ((target: TemplateNode) => void)} fn
   */
  ensure(e, r) {
    var a = (
      /** @type {Batch} */
      ee
    ), n = Pn();
    if (r && !this.#r.has(e) && !this.#e.has(e))
      if (n) {
        var i = Jt(), l = Xt();
        mt(i, l);
        var c = Pt(() => r(l));
        c.f |= 33554432, a.unskip_new_effect(c), this.#e.set(e, { effect: c, fragment: i });
      } else
        this.#r.set(
          e,
          Pt(() => r(this.anchor))
        );
    if (this.#t.set(a, e), n) {
      for (const [o, u] of this.#r)
        o === e ? a.unskip_effect(u) : a.skip_effect(u);
      for (const [o, u] of this.#e)
        o === e ? a.unskip_effect(u.effect) : a.skip_effect(u.effect);
      a.oncommit(this.#l), a.ondiscard(this.#s);
    } else
      this.#l(a);
  }
}
function ge(t, e, ...r) {
  var a = new Un(t);
  Rr(() => {
    const n = e() ?? null;
    a.ensure(n, n && ((i) => n(i, ...r)));
  }, 65536);
}
function S(t, e, r = !1) {
  var a = new Un(t), n = r ? 65536 : 0;
  function i(l, c) {
    a.ensure(l, c);
  }
  Rr(() => {
    var l = !1;
    e((c, o = 0) => {
      l = !0, i(o, c);
    }), l || i(-1, null);
  }, n);
}
function qn(t) {
  var e, r, a = "";
  if (typeof t == "string" || typeof t == "number") a += t;
  else if (typeof t == "object") if (Array.isArray(t)) {
    var n = t.length;
    for (e = 0; e < n; e++) t[e] && (r = qn(t[e])) && (a && (a += " "), a += r);
  } else for (r in t) t[r] && (a && (a += " "), a += r);
  return a;
}
function Vl() {
  for (var t, e, r = 0, a = "", n = arguments.length; r < n; r++) (t = arguments[r]) && (e = qn(t)) && (a && (a += " "), a += e);
  return a;
}
function Le(t) {
  return typeof t == "object" ? Vl(t) : t ?? "";
}
const Da = [...` 	
\r\f \v\uFEFF`];
function Bl(t, e, r) {
  var a = t == null ? "" : "" + t;
  if (e && (a = a ? a + " " + e : e), r) {
    for (var n of Object.keys(r))
      if (r[n])
        a = a ? a + " " + n : n;
      else if (a.length)
        for (var i = n.length, l = 0; (l = a.indexOf(n, l)) >= 0; ) {
          var c = l + i;
          (l === 0 || Da.includes(a[l - 1])) && (c === a.length || Da.includes(a[c])) ? a = (l === 0 ? "" : a.substring(0, l)) + a.substring(c + 1) : l = c;
        }
  }
  return a === "" ? null : a;
}
function zl(t, e) {
  return t == null ? null : String(t);
}
function At(t, e) {
  return e;
}
function Hl(t, e, r) {
  for (var a = [], n = e.length, i, l = 0; l < n; l++) {
    let d = e[l];
    oa(
      d,
      () => {
        if (i) {
          if (i.pending.delete(d), i.done.add(d), i.pending.size === 0) {
            var v = (
              /** @type {Set<EachOutroGroup>} */
              t.outrogroups
            );
            ta(t, na(i.done)), v.delete(i), v.size === 0 && (t.outrogroups = null);
          }
        } else
          a.push(d);
      },
      !1
    );
  }
  if (a.length === n) {
    var c = r !== null && t.pending.size === 0;
    if (c) {
      var o = (
        /** @type {Element} */
        r
      ), u = (
        /** @type {Element} */
        wl(o)
      );
      bl(u), mt(u, o), t.items.clear();
    }
    ta(t, e, !c);
  } else {
    i = {
      pending: new Set(e),
      done: new Set(a)
    };
    for (const d of a)
      i.pending.delete(d);
    (t.outrogroups ??= /* @__PURE__ */ new Set()).add(i);
  }
}
function Gn(t) {
  var e = /* @__PURE__ */ new Set();
  for (const r of t.pending.values())
    for (const a of r)
      e.add(
        /** @type {EachItem} */
        t.items.get(a).e
      );
  return e;
}
function ta(t, e, r = !0) {
  for (var a = t.pending.size > 0 ? Gn(t) : void 0, n = 0; n < e.length; n++) {
    var i = e[n];
    if (a?.has(i)) {
      i.f |= 33554432;
      const l = Jt();
      bn(i, l), i !== t.effect.last && (We(t, i.prev, i.next), We(t, t.effect.last, i), We(t, i, null));
    } else
      dt(e[n], r);
  }
}
function Ul(t, e) {
  if (t.outrogroups !== null) {
    for (const r of t.outrogroups)
      if (r.pending.has(e) || r.done.has(e)) return !0;
  }
  return !1;
}
var Na = /* @__PURE__ */ new WeakMap(), Fa = {};
function Ma() {
  var t = Na.get(Fa);
  if (t) return t;
  var e = Xt();
  return Na.set(Fa, e), e;
}
function fe(t, e, r, a, n, i = null) {
  var l = t, c = /* @__PURE__ */ new Map(), o = (e & Ga) !== 0;
  if (o) {
    var u = (
      /** @type {Element} */
      t
    );
    l = /** @type {Text} */
    mt(u, Xt());
  }
  var d = null, v = /* @__PURE__ */ sn(() => {
    var k = r();
    return (
      /** @type {V[]} */
      wr(k) ? k : k == null ? [] : na(k)
    );
  }), h = /* @__PURE__ */ new Map(), g = !0;
  function f(k) {
    if ((T.effect.f & 16384) === 0) {
      T.pending.delete(k);
      var p = s(v);
      T.fallback = d, ql(T, p, l, e, a), d !== null && (p.length === 0 ? (d.f & 33554432) === 0 ? gr(d) : (d.f ^= 33554432, Ut(d, null, l)) : oa(d, () => {
        d = null;
      })), m();
    }
  }
  function _(k) {
    T.pending.delete(k), (T.effect.f & 16384) === 0 && m();
  }
  function m() {
    for (var k, p = T.effect.last; p !== null; ) {
      var F = p.prev;
      if ((p.f & 32) !== 0 && p !== d) {
        if ((p.f & 33554432) === 0) break;
        k ??= Gn(T), !k.has(p) && !Ul(T, p) && dt(p);
      }
      p = F;
    }
  }
  var C = Rr(() => {
    for (var k = (
      /** @type {V[]} */
      s(v)
    ), p = k.length, F = /* @__PURE__ */ new Set(), D = (
      /** @type {Batch} */
      ee
    ), z = Pn(), B = 0; B < p; B += 1) {
      var j = k[B], L = a(j, B), P = g ? null : c.get(L);
      P ? (P.v && Wr(P.v, j), P.i && Wr(P.i, B), z && D.unskip_effect(P.e)) : (P = Gl(
        c,
        g ? l : Ma(),
        j,
        L,
        B,
        n,
        e,
        r
      ), g || (P.e.f |= 33554432, z && D.unskip_new_effect(P.e)), c.set(L, P)), F.add(L);
    }
    if (p === 0 && i && !d && (g ? d = Pt(() => i(l)) : (d = Pt(() => i(Ma())), d.f |= 33554432, z && D.unskip_new_effect(d))), z && d !== null && (p === 0 ? D.unskip_effect(d) : D.skip_effect(d)), p > F.size && Ti(), !g)
      if (h.set(D, F), z) {
        for (const [K, G] of c)
          F.has(K) || D.skip_effect(G.e);
        D.oncommit(f), D.ondiscard(_);
      } else
        f(D);
    s(v);
  }), T = { effect: C, flags: e, items: c, pending: h, outrogroups: null, fallback: d };
  g = !1;
}
function zt(t) {
  for (; t !== null && (t.f & 32) === 0; )
    t = t.next;
  return t;
}
function ql(t, e, r, a, n) {
  var i = (a & ii) !== 0, l = e.length, c = t.items, o = zt(t.effect.first), u, d = null, v, h = [], g = [], f, _, m, C;
  if (i)
    for (C = 0; C < l; C += 1)
      f = e[C], _ = n(f, C), m = /** @type {EachItem} */
      c.get(_).e, (m.f & 33554432) === 0 && (m.nodes?.a?.measure(), (v ??= /* @__PURE__ */ new Set()).add(m));
  for (C = 0; C < l; C += 1) {
    if (f = e[C], _ = n(f, C), m = /** @type {EachItem} */
    c.get(_).e, t.outrogroups !== null)
      for (const L of t.outrogroups)
        L.pending.delete(m), L.done.delete(m);
    if ((m.f & 8192) !== 0 && (gr(m), i && (m.nodes?.a?.unfix(), (v ??= /* @__PURE__ */ new Set()).delete(m))), (m.f & 33554432) !== 0)
      if (m.f ^= 33554432, m === o)
        Ut(m, null, r);
      else {
        var T = d ? d.next : o;
        m === t.effect.last && (t.effect.last = m.prev), m.prev && (m.prev.next = m.next), m.next && (m.next.prev = m.prev), We(t, d, m), We(t, m, T), Ut(m, T, r), d = m, h = [], g = [], o = zt(d.next);
        continue;
      }
    if (m !== o) {
      if (u !== void 0 && u.has(m)) {
        if (h.length < g.length) {
          var k = g[0], p;
          d = k.prev;
          var F = h[0], D = h[h.length - 1];
          for (p = 0; p < h.length; p += 1)
            Ut(h[p], k, r);
          for (p = 0; p < g.length; p += 1)
            u.delete(g[p]);
          We(t, F.prev, D.next), We(t, d, F), We(t, D, k), o = k, d = D, C -= 1, h = [], g = [];
        } else
          u.delete(m), Ut(m, o, r), We(t, m.prev, m.next), We(t, m, d === null ? t.effect.first : d.next), We(t, d, m), d = m;
        continue;
      }
      for (h = [], g = []; o !== null && o !== m; )
        (u ??= /* @__PURE__ */ new Set()).add(o), g.push(o), o = zt(o.next);
      if (o === null)
        continue;
    }
    (m.f & 33554432) === 0 && h.push(m), d = m, o = zt(m.next);
  }
  if (t.outrogroups !== null) {
    for (const L of t.outrogroups)
      L.pending.size === 0 && (ta(t, na(L.done)), t.outrogroups?.delete(L));
    t.outrogroups.size === 0 && (t.outrogroups = null);
  }
  if (o !== null || u !== void 0) {
    var z = [];
    if (u !== void 0)
      for (m of u)
        (m.f & 8192) === 0 && z.push(m);
    for (; o !== null; )
      (o.f & 8192) === 0 && o !== t.fallback && z.push(o), o = zt(o.next);
    var B = z.length;
    if (B > 0) {
      var j = (a & Ga) !== 0 && l === 0 ? r : null;
      if (i) {
        for (C = 0; C < B; C += 1)
          z[C].nodes?.a?.measure();
        for (C = 0; C < B; C += 1)
          z[C].nodes?.a?.fix();
      }
      Hl(t, z, j);
    }
  }
  i && Ot(() => {
    if (v !== void 0)
      for (m of v)
        m.nodes?.a?.apply();
  });
}
function Gl(t, e, r, a, n, i, l, c) {
  var o = (l & ai) !== 0 ? (l & li) === 0 ? /* @__PURE__ */ qi(r, !1, !1) : Wt(r) : null, u = (l & ni) !== 0 ? Wt(n) : null;
  return {
    v: o,
    i: u,
    e: Pt(() => (i(e, o ?? r, u ?? n, c), () => {
      t.delete(a);
    }))
  };
}
function Ut(t, e, r) {
  if (t.nodes)
    for (var a = t.nodes.start, n = t.nodes.end, i = e && (e.f & 33554432) === 0 ? (
      /** @type {EffectNodes} */
      e.nodes.start
    ) : r; a !== null; ) {
      var l = (
        /** @type {TemplateNode} */
        /* @__PURE__ */ rr(a)
      );
      if ($t(i, a), a === n)
        return;
      a = l;
    }
}
function We(t, e, r) {
  e === null ? t.effect.first = r : e.next = r, r === null ? t.effect.last = e : r.prev = e;
}
function jl(t, e, r = !1, a = !1, n = !1, i = !1, l) {
  var c = t, o = "";
  if (r)
    var u = (
      /** @type {Element} */
      t
    );
  R(() => {
    var d = (
      /** @type {Effect} */
      ve
    );
    if (o !== (o = e() ?? "")) {
      if (r) {
        d.nodes = null, $r(
          u,
          /** @type {string} */
          o
        ), o !== "" && bt(
          /** @type {TemplateNode} */
          /* @__PURE__ */ Oe(u),
          /** @type {TemplateNode} */
          Qt(u)
        );
        return;
      }
      if (d.nodes !== null && (_n(
        d.nodes.start,
        /** @type {TemplateNode} */
        d.nodes.end
      ), d.nodes = null), o !== "") {
        var v = a ? vi : n ? _i : void 0, h = (
          /** @type {HTMLTemplateElement | SVGElement | MathMLElement} */
          Yn(a ? "svg" : n ? "math" : "template", v)
        );
        $r(
          h,
          /** @type {any} */
          o
        );
        var g = a || n ? h : (
          /** @type {HTMLTemplateElement} */
          h.content
        );
        if (bt(
          /** @type {TemplateNode} */
          /* @__PURE__ */ Oe(g),
          /** @type {TemplateNode} */
          Qt(g)
        ), a || n)
          for (; /* @__PURE__ */ Oe(g); )
            $t(
              c,
              /** @type {TemplateNode} */
              /* @__PURE__ */ Oe(g)
            );
        else
          $t(c, g);
      }
    }
  });
}
function ke(t, e, r, a, n, i) {
  var l = (
    /** @type {any} */
    t[qr]
  );
  if (l !== r || l === void 0 || // for edge case of `class={undefined}`
  // custom renderers only deal in attributes, so rather than toggling individual classes
  // (which would mean editing the `class` attribute), always set the whole thing
  ia) {
    var c = Bl(r, a, i);
    c == null ? Sr(t, "class") : e ? t.className = c : ma(t, "class", c), t[qr] = r;
  } else if (i && n !== i)
    for (var o in i) {
      var u = !!i[o];
      (n == null || u !== !!n[o]) && Dl(
        /** @type {HTMLElement} */
        t,
        o,
        u
      );
    }
  return i;
}
function Ie(t, e, r, a) {
  var n = (
    /** @type {any} */
    t[Gr]
  );
  if (n !== e || ia) {
    var i = zl(e);
    i == null ? Sr(t, "style") : Sl(
      /** @type {HTMLElement} */
      t,
      i
    ), t[Gr] = e;
  }
  return a;
}
function Kl(t, e) {
  e ? Rl(t, "selected") || ma(t, "selected", "") : Sr(t, "selected");
}
function Wl(t, e) {
  var r = t.__defaultValue, a = t.multiple, n = a ? r ?? [] : null;
  if (!(a && !wr(n))) {
    t.selectedIndex;
    for (var i of t.options) {
      var l = Mt(i);
      Kl(
        i,
        a ? (
          /** @type {any[]} */
          n.includes(l)
        ) : ga(l, r)
      );
    }
  }
}
function jn(t, e, r = !1) {
  if (t.multiple) {
    if (e == null)
      return;
    if (!wr(e))
      return gi();
    for (var a of t.options)
      a.selected = e.includes(Mt(a));
    return;
  }
  for (a of t.options) {
    var n = Mt(a);
    if (ga(n, e)) {
      a.selected = !0;
      return;
    }
  }
  (!r || e !== void 0) && (t.selectedIndex = -1);
}
function Zl(t) {
  var e = new MutationObserver((r) => {
    r.every(Jl) || ("__defaultValue" in t && Wl(t), "__value" in t && jn(t, t.__value));
  });
  e.observe(t, {
    // Listen to option element changes
    childList: !0,
    subtree: !0,
    // because of <optgroup>
    // Listen to option element value attribute changes
    // (doesn't get notified of select value changes,
    // because that property is not reflected as an attribute)
    attributes: !0,
    attributeFilter: ["value"]
  }), Tr(() => {
    e.disconnect();
  });
}
function Xl(t, e, r = e) {
  var a = /* @__PURE__ */ new WeakSet(), n = !0;
  Cr(t, "change", (i) => {
    var l = i ? "[selected]" : ":checked", c;
    if (t.multiple)
      c = [].map.call(t.querySelectorAll(l), Mt);
    else {
      var o = t.querySelector(l) ?? // will fall back to first non-disabled option if no option is selected
      t.querySelector("option:not([disabled])");
      c = o && Mt(o);
    }
    r(c), t.__value = c, ee !== null && a.add(ee);
  }), dn(() => {
    var i = e();
    if (!(t === document.activeElement && a.has(
      /** @type {Batch} */
      be
    ))) {
      if (jn(t, i, n), n && i === void 0) {
        var l = t.querySelector(":checked");
        l !== null && (i = Mt(l), r(i));
      }
      t.__value = i, n = !1;
    }
  });
}
function Mt(t) {
  return "__value" in t ? t.__value : t.value;
}
function Jl(t) {
  if (
    /** @type {Element} */
    t.target.closest("selectedcontent") !== null
  )
    return !0;
  if (t.type === "childList") {
    var e = [...t.addedNodes, ...t.removedNodes];
    return e.length > 0 && e.every((r) => r.nodeName === "SELECTEDCONTENT");
  }
  return !1;
}
const Ql = /* @__PURE__ */ Symbol("is custom element"), $l = /* @__PURE__ */ Symbol("is html"), es = ri ? "progress" : "PROGRESS";
function ts(t, e) {
  var r = Ea(t);
  r.value === (r.value = // treat null and undefined the same for the initial value
  e ?? void 0) || // `progress` elements always need their value set when it's `0`
  /** @type {any} */
  t.value === e && (e !== 0 || ba(t) !== es) || xl(t, e);
}
function Yr(t, e) {
  var r = Ea(t);
  r.checked !== (r.checked = // treat null and undefined the same for the initial value
  e ?? void 0) && Tl(t, e);
}
function E(t, e, r, a) {
  var n = Ea(t), i = n[e];
  i !== (n[e] = r) && (e === "loading" && (t[ti] = r), r == null ? Sr(t, e) : typeof r != "string" && rs(t).has(e) ? t[e] = r : ma(t, e, r));
}
function Ea(t) {
  return (
    /** @type {Record<string | symbol, unknown>} **/
    /** @type {any} */
    t[qa] ??= {
      [Ql]: ba(t).includes("-"),
      [$l]: t.namespaceURI === Ka
    }
  );
}
var Oa = /* @__PURE__ */ new Map();
function rs(t) {
  var e = kl(t, "is"), r = e || ba(t), a = Oa.get(r);
  if (a) return a;
  a = /* @__PURE__ */ new Set(), (!customElements || !(e || r.includes("-")) || customElements.get(e || r.toLowerCase())) && Oa.set(r, a);
  for (var n, i = t, l = Element.prototype; l !== i; ) {
    n = bi(i);
    for (var c in n)
      n[c].set && // better safe than sorry, we don't want spread attributes to mess with HTML content
      c !== "innerHTML" && c !== "textContent" && c !== "innerText" && a.add(c);
    i = Xa(i);
  }
  return a;
}
function er(t, e, r = e) {
  var a = /* @__PURE__ */ new WeakSet();
  Cr(t, "input", async (n) => {
    var i = n ? t.defaultValue : t.value;
    if (i = Br(t) ? zr(i) : i, r(i), ee !== null && a.add(ee), await _l(), i !== (i = e())) {
      var l = t.selectionStart, c = t.selectionEnd, o = t.value.length;
      if (t.value = i ?? "", c !== null) {
        var u = t.value.length;
        l === c && c === o && u > o ? (t.selectionStart = u, t.selectionEnd = u) : (t.selectionStart = l, t.selectionEnd = Math.min(c, u));
      }
    }
  }), // If we are hydrating and the value has since changed,
  // then use the updated value from the input instead.
  // If defaultValue is set, then value == defaultValue
  // TODO Svelte 6: remove input.value check and set to empty string?
  Bt(e) == null && t.value && (r(Br(t) ? zr(t.value) : t.value), ee !== null && a.add(ee)), kr(() => {
    var n = e();
    t === document.activeElement && a.has(
      /** @type {Batch} */
      be
    ) || Br(t) && n === zr(t.value) || t.type === "date" && !n && !t.value || n !== t.value && (t.value = n ?? "");
  });
}
const Vr = /* @__PURE__ */ new Set();
function as(t, e, r, a, n = a) {
  var i = r.getAttribute("type") === "checkbox", l = t;
  if (e !== null)
    for (var c of e)
      l = l[c] ??= [];
  l.push(r), Cr(
    r,
    "change",
    () => {
      var o = r.__value;
      i && (o = ns(l, o, r.checked)), n(o);
    },
    // TODO better default value handling
    () => n(i ? [] : null)
  ), kr(() => {
    var o = a();
    i ? (o = o || [], r.checked = o.includes(r.__value)) : r.checked = ga(r.__value, o);
  }), Tr(() => {
    var o = l.indexOf(r);
    o !== -1 && l.splice(o, 1);
  }), Vr.has(l) || (Vr.add(l), Ot(() => {
    l.sort((o, u) => o.compareDocumentPosition(u) === 4 ? -1 : 1), Vr.delete(l);
  })), Ot(() => {
  });
}
function Kn(t, e, r = e) {
  Cr(t, "change", (a) => {
    var n = a ? t.defaultChecked : t.checked;
    r(n);
  }), // If we are hydrating and the value has since changed,
  // then use the update value from the input instead.
  // If defaultChecked is set, then checked == defaultChecked
  Bt(e) == null && r(t.checked), kr(() => {
    var a = e();
    t.checked = !!a;
  });
}
function ns(t, e, r) {
  for (var a = /* @__PURE__ */ new Set(), n = 0; n < t.length; n += 1)
    t[n].checked && a.add(t[n].__value);
  return r || a.delete(e), Array.from(a);
}
function Br(t) {
  var e = t.type;
  return e === "number" || e === "range";
}
function zr(t) {
  return t === "" ? null : +t;
}
function Hr(t, e) {
  return t === e || t?.[kt] === e;
}
function Dr(t = Qa(), e, r, a) {
  var n = (
    /** @type {ComponentContext} */
    ze.r
  ), i = (
    /** @type {Effect} */
    ve
  );
  return dn(() => {
    var l, c;
    return kr(() => {
      l = c, c = [], Bt(() => {
        Hr(r(...c), t) || (e(t, ...c), l && Hr(r(...l), t) && e(null, ...l));
      });
    }), () => {
      let o = i;
      for (; o !== n && o.parent !== null && o.parent.f & 33554432; )
        o = o.parent;
      const u = () => {
        c && Hr(r(...c), t) && e(null, ...c);
      }, d = o.teardown;
      o.teardown = () => {
        u(), d?.();
      };
    };
  }), t;
}
let sr = !1;
function is(t) {
  var e = sr;
  try {
    return sr = !1, [t(), sr];
  } finally {
    sr = e;
  }
}
function A(t, e, r, a) {
  var n = !0, i = (r & ci) !== 0, l = (r & ui) !== 0, c = (
    /** @type {V} */
    a
  ), o = !0, u = (
    /** @type {Derived<V> | undefined} */
    void 0
  ), d = () => l && n ? (u ??= /* @__PURE__ */ Kt(
    /** @type {() => V} */
    a
  ), s(u)) : (o && (o = !1, c = l ? Bt(
    /** @type {() => V} */
    a
  ) : (
    /** @type {V} */
    a
  )), c);
  let v;
  if (i) {
    var h = kt in t || ei in t;
    v = Nt(t, e)?.set ?? (h && e in t ? (p) => t[e] = p : void 0);
  }
  var g, f = !1;
  i ? [g, f] = is(() => (
    /** @type {V} */
    t[e]
  )) : g = /** @type {V} */
  t[e], g === void 0 && a !== void 0 && (g = d(), v && (Si(), v(g)));
  var _;
  if (_ = () => {
    var p = (
      /** @type {V} */
      t[e]
    );
    return p === void 0 ? d() : (o = !0, p);
  }, (r & oi) === 0)
    return _;
  if (v) {
    var m = t.$$legacy;
    return (
      /** @type {() => V} */
      (function(p, F) {
        return arguments.length > 0 ? ((!F || m || f) && v(F ? _() : p), p) : _();
      })
    );
  }
  var C = !1, T = ((r & si) !== 0 ? Kt : sn)(() => (C = !1, _()));
  i && s(T);
  var k = (
    /** @type {Effect} */
    ve
  );
  return (
    /** @type {() => V} */
    (function(p, F) {
      if (arguments.length > 0) {
        const D = F ? s(T) : i ? $e(p) : p;
        return X(T, D), C = !0, c !== void 0 && (c = D), p;
      }
      return at && C || (k.f & 16384) !== 0 ? T.v : s(T);
    })
  );
}
const ls = {
  home: '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
  dashboard: '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
  users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
  settings: '<path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3"/><circle cx="12" cy="4" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="14" cy="20" r="2"/>',
  bell: '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
  search: '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
  menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
  "chevron-down": '<path d="m6 9 6 6 6-6"/>',
  "chevron-up": '<path d="m18 15-6-6-6 6"/>',
  "chevron-left": '<path d="m15 18-6-6 6-6"/>',
  "chevron-right": '<path d="m9 18 6-6-6-6"/>',
  sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
  moon: '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
  monitor: '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
  x: '<path d="M18 6 6 18M6 6l12 12"/>',
  check: '<path d="M20 6 9 17l-5-5"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  trash: '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
  pencil: '<path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
  download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
  upload: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
  "log-out": '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
  database: '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
  activity: '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
  book: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
  "file-text": '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h6M16 13H8M16 17H8M10 9H8"/>',
  graduation: '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/>',
  "trending-up": '<path d="M22 7 13.5 15.5 8.5 10.5 2 17"/><path d="M16 7h6v6"/>',
  "trending-down": '<path d="M22 17 13.5 8.5 8.5 13.5 2 7"/><path d="M16 17h6v-6"/>',
  "alert-circle": '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
  info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
  "check-circle": '<path d="M21.8 10A10 10 0 1 1 17 3.34"/><path d="m9 11 3 3L22 4"/>',
  "alert-triangle": '<path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4M12 17h.01"/>',
  sparkles: '<path d="m12 3-1.9 5.8L4 10.7l6.1 1.9L12 18.4l1.9-5.8L20 10.7l-6.1-1.9Z"/><path d="M19 3v4M21 5h-4"/>',
  filter: '<path d="M22 3H2l8 9.5V19l4 2v-8.5Z"/>',
  columns: '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 3v18"/>',
  "arrow-up": '<path d="m5 12 7-7 7 7M12 19V5"/>',
  "arrow-down": '<path d="M12 5v14m-7-7 7 7 7-7"/>',
  "arrow-left": '<path d="m12 19-7-7 7-7M19 12H5"/>',
  "arrow-right": '<path d="M5 12h14m-7-7 7 7-7 7"/>',
  calendar: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  clock: '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  mail: '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
  lock: '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
  more: '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
  package: '<path d="m16.5 9.4-9-5.19M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="M3.27 6.96 12 12.01l8.73-5.05M12 22.08V12"/>',
  "bar-chart": '<path d="M12 20V10M18 20V4M6 20v-4"/>',
  "pie-chart": '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
  refresh: '<path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>',
  globe: '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20"/>',
  folder: '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.9 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>'
};
var ss = /* @__PURE__ */ nt('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" focusable="false"></svg>');
function le(t, e) {
  let r = A(e, "size", 3, 18), a = A(e, "strokeWidth", 3, 1.8), n = A(e, "class", 3, "");
  const i = /* @__PURE__ */ U(() => ls[e.name]);
  var l = ss();
  jl(l, () => s(i), !0), R(() => {
    E(l, "width", r()), E(l, "height", r()), E(l, "stroke-width", a()), ke(l, 0, Le(n())), E(l, "role", e.label ? "img" : void 0), E(l, "aria-label", e.label), E(l, "aria-hidden", e.label ? void 0 : "true");
  }), b(t, l);
}
function qe(...t) {
  return t.filter((e) => typeof e == "string" && e.length > 0).join(" ");
}
function Wn(t = "sc") {
  return `${t}-${Math.random().toString(36).slice(2, 9)}`;
}
function os(t, e = "id-ID") {
  return new Intl.NumberFormat(e).format(t);
}
function gu(t, e = "id-ID") {
  const r = t instanceof Date ? t : new Date(t);
  return Number.isNaN(r.getTime()) ? String(t) : new Intl.DateTimeFormat(e, { dateStyle: "medium" }).format(r);
}
function cs(t, e = "id-ID") {
  const a = (t instanceof Date ? t : new Date(t)).getTime() - Date.now();
  if (Number.isNaN(a))
    return String(t);
  const n = [
    ["year", 31536e6],
    ["month", 2592e6],
    ["day", 864e5],
    ["hour", 36e5],
    ["minute", 6e4]
  ], i = new Intl.RelativeTimeFormat(e, { numeric: "auto" });
  for (const [l, c] of n)
    if (Math.abs(a) >= c)
      return i.format(Math.round(a / c), l);
  return i.format(Math.round(a / 1e3), "second");
}
var Ia = /* @__PURE__ */ x('<span class="sc-spinner" aria-hidden="true"></span>'), us = /* @__PURE__ */ x("<a><!> <!></a>"), fs = /* @__PURE__ */ x("<button><!> <!></button>");
function yr(t, e) {
  se(e, !0);
  let r = A(e, "variant", 3, "primary"), a = A(e, "size", 3, "md"), n = A(e, "type", 3, "button"), i = A(e, "disabled", 3, !1), l = A(e, "loading", 3, !1), c = A(e, "block", 3, !1), o = A(e, "iconOnly", 3, !1);
  const u = /* @__PURE__ */ U(() => qe("sc-btn", `sc-btn--${r()}`, a() !== "md" && `sc-btn--${a()}`, o() && "sc-btn--icon", c() && "sc-btn--block"));
  var d = Ce(), v = de(d);
  {
    var h = (f) => {
      var _ = us(), m = w(_);
      {
        var C = (k) => {
          var p = Ia();
          b(k, p);
        };
        S(m, (k) => {
          l() && k(C);
        });
      }
      var T = y(m, 2);
      ge(T, () => e.children ?? De), R(() => {
        E(_, "href", e.href), ke(_, 1, Le(s(u))), E(_, "aria-label", e.ariaLabel), E(_, "title", e.title);
      }), J("click", _, function(...k) {
        e.onclick?.apply(this, k);
      }), b(f, _);
    }, g = (f) => {
      var _ = fs(), m = w(_);
      {
        var C = (k) => {
          var p = Ia();
          b(k, p);
        };
        S(m, (k) => {
          l() && k(C);
        });
      }
      var T = y(m, 2);
      ge(T, () => e.children ?? De), R(() => {
        E(_, "type", n()), ke(_, 1, Le(s(u))), _.disabled = i(), E(_, "aria-busy", l() || void 0), E(_, "aria-label", e.ariaLabel), E(_, "title", e.title), E(_, "name", e.name), ts(_, e.value), E(_, "form", e.form);
      }), J("click", _, function(...k) {
        e.onclick?.apply(this, k);
      }), b(f, _);
    };
    S(v, (f) => {
      e.href && !i() ? f(h) : f(g, -1);
    });
  }
  b(t, d), oe();
}
me(["click"]);
var La = /* @__PURE__ */ x("<input/>");
function mu(t, e) {
  se(e, !0);
  let r = A(e, "type", 3, "text"), a = A(e, "value", 15, ""), n = A(e, "required", 3, !1), i = A(e, "disabled", 3, !1), l = A(e, "readonly", 3, !1), c = A(e, "invalid", 3, !1), o = A(e, "size", 3, "md");
  var u = Ce(), d = de(u);
  {
    var v = (g) => {
      var f = La();
      R(
        (_) => {
          E(f, "id", e.id), E(f, "type", r()), ke(f, 1, _), E(f, "placeholder", e.placeholder), E(f, "name", e.name), E(f, "autocomplete", e.autocomplete), f.required = n(), f.disabled = i(), f.readOnly = l(), E(f, "min", e.min), E(f, "max", e.max), E(f, "step", e.step), E(f, "maxlength", e.maxlength), E(f, "aria-invalid", c() || void 0), E(f, "aria-describedby", e.describedBy);
        },
        [
          () => Le(qe("sc-input", o() === "sm" && "sc-input--sm"))
        ]
      ), J("input", f, function(..._) {
        e.oninput?.apply(this, _);
      }), J("change", f, function(..._) {
        e.onchange?.apply(this, _);
      }), er(f, a), b(g, f);
    }, h = (g) => {
      var f = La();
      R(
        (_) => {
          E(f, "id", e.id), E(f, "type", r()), ke(f, 1, _), E(f, "placeholder", e.placeholder), E(f, "name", e.name), E(f, "autocomplete", e.autocomplete), f.required = n(), f.disabled = i(), f.readOnly = l(), E(f, "maxlength", e.maxlength), E(f, "inputmode", e.inputmode), E(f, "aria-invalid", c() || void 0), E(f, "aria-describedby", e.describedBy);
        },
        [
          () => Le(qe("sc-input", o() === "sm" && "sc-input--sm"))
        ]
      ), J("input", f, function(..._) {
        e.oninput?.apply(this, _);
      }), J("change", f, function(..._) {
        e.onchange?.apply(this, _);
      }), er(f, a), b(g, f);
    };
    S(d, (g) => {
      r() === "number" ? g(v) : g(h, -1);
    });
  }
  b(t, u), oe();
}
me(["input", "change"]);
var ds = /* @__PURE__ */ x('<textarea class="sc-textarea"></textarea>');
function bu(t, e) {
  se(e, !0);
  let r = A(e, "value", 15, ""), a = A(e, "rows", 3, 4), n = A(e, "required", 3, !1), i = A(e, "disabled", 3, !1), l = A(e, "readonly", 3, !1), c = A(e, "invalid", 3, !1);
  var o = ds();
  R(() => {
    E(o, "id", e.id), E(o, "placeholder", e.placeholder), E(o, "name", e.name), E(o, "rows", a()), o.required = n(), o.disabled = i(), o.readOnly = l(), E(o, "maxlength", e.maxlength), E(o, "aria-invalid", c() || void 0), E(o, "aria-describedby", e.describedBy);
  }), J("input", o, function(...u) {
    e.oninput?.apply(this, u);
  }), er(o, r), b(t, o), oe();
}
me(["input"]);
var Pa = /* @__PURE__ */ x("<option> </option>"), vs = /* @__PURE__ */ x('<select class="sc-select"><!><!></select>');
function Eu(t, e) {
  se(e, !0);
  let r = A(e, "value", 15, ""), a = A(e, "required", 3, !1), n = A(e, "disabled", 3, !1), i = A(e, "invalid", 3, !1);
  var l = vs(), c = w(l);
  {
    var o = (d) => {
      var v = Pa(), h = H(v, !0);
      v.value = v.__value = "", R(() => O(h, e.placeholder)), b(d, v);
    };
    S(c, (d) => {
      e.placeholder && d(o);
    });
  }
  var u = y(c);
  fe(u, 17, () => e.options, (d) => d.value, (d, v) => {
    var h = Pa(), g = H(h, !0), f = {};
    R(() => {
      h.disabled = s(v).disabled, O(g, s(v).label), f !== (f = s(v).value) && (h.value = (h.__value = f) ?? "");
    }), b(d, h);
  }), Zl(l), R(() => {
    E(l, "id", e.id), E(l, "name", e.name), l.required = a(), l.disabled = n(), E(l, "aria-invalid", i() || void 0), E(l, "aria-describedby", e.describedBy);
  }), J("change", l, function(...d) {
    e.onchange?.apply(this, d);
  }), Xl(l, r), b(t, l), oe();
}
me(["change"]);
var _s = /* @__PURE__ */ x('<span class="sc-check__description"> </span>'), hs = /* @__PURE__ */ x('<label class="sc-check"><input type="checkbox"/> <span class="sc-check__text"><span> </span> <!></span></label>');
function yu(t, e) {
  se(e, !0);
  let r = A(e, "checked", 15, !1), a = A(e, "disabled", 3, !1), n = A(e, "required", 3, !1);
  var i = hs(), l = w(i), c, o = y(l, 2), u = w(o), d = H(u, !0), v = y(u, 2);
  {
    var h = (g) => {
      var f = _s(), _ = H(f, !0);
      R(() => O(_, e.description)), b(g, f);
    };
    S(v, (g) => {
      e.description && g(h);
    });
  }
  R(() => {
    E(i, "for", e.id), E(l, "id", e.id), E(l, "name", e.name), l.disabled = a(), l.required = n(), c !== (c = e.value) && (l.value = (l.__value = c) ?? ""), O(d, e.label);
  }), J("change", l, function(...g) {
    e.onchange?.apply(this, g);
  }), Kn(l, r), b(t, i), oe();
}
me(["change"]);
var gs = /* @__PURE__ */ x('<span class="sc-field__label"> </span>'), ms = /* @__PURE__ */ x('<span class="sc-check__description"> </span>'), bs = /* @__PURE__ */ x('<label class="sc-check"><input type="radio"/> <span class="sc-check__text"><span> </span> <!></span></label>'), Es = /* @__PURE__ */ x('<div class="sc-field" role="radiogroup"><!> <div></div></div>');
function wu(t, e) {
  se(e, !0);
  const r = [];
  let a = A(e, "value", 15, ""), n = A(e, "disabled", 3, !1), i = A(e, "inline", 3, !1);
  var l = Es(), c = w(l);
  {
    var o = (d) => {
      var v = gs(), h = H(v, !0);
      R(() => {
        E(v, "id", `${e.id}-legend`), O(h, e.legend);
      }), b(d, v);
    };
    S(c, (d) => {
      e.legend && d(o);
    });
  }
  var u = y(c, 2);
  fe(u, 23, () => e.options, (d) => d.value, (d, v, h) => {
    var g = bs(), f = w(g), _, m = y(f, 2), C = w(m), T = H(C, !0), k = y(C, 2);
    {
      var p = (F) => {
        var D = ms(), z = H(D, !0);
        R(() => O(z, s(v).description)), b(F, D);
      };
      S(k, (F) => {
        s(v).description && F(p);
      });
    }
    R(() => {
      E(g, "for", `${e.id}-${s(h)}`), E(f, "id", `${e.id}-${s(h)}`), E(f, "name", e.name), f.disabled = n(), _ !== (_ = s(v).value) && (f.value = (f.__value = _) ?? ""), O(T, s(v).label);
    }), J("change", f, function(...F) {
      (s(v).disabled ? void 0 : e.onchange)?.apply(this, F);
    }), as(
      r,
      [],
      f,
      () => (s(v).value, a()),
      a
    ), b(d, g);
  }), R(() => {
    E(l, "aria-labelledby", e.legend ? `${e.id}-legend` : void 0), Ie(u, i() ? "display:flex;flex-wrap:wrap;gap:1rem" : "display:flex;flex-direction:column;gap:.5rem");
  }), b(t, l), oe();
}
me(["change"]);
var ys = /* @__PURE__ */ x('<span class="sc-check__description"> </span>'), ws = /* @__PURE__ */ x('<label class="sc-switch"><input type="checkbox" role="switch"/> <span class="sc-switch__track" aria-hidden="true"><span class="sc-switch__thumb"></span></span> <span class="sc-check__text"><span> </span> <!></span></label>');
function pu(t, e) {
  se(e, !0);
  let r = A(e, "checked", 15, !1), a = A(e, "disabled", 3, !1);
  var n = ws(), i = w(n), l = y(i, 4), c = w(l), o = H(c, !0), u = y(c, 2);
  {
    var d = (v) => {
      var h = ys(), g = H(h, !0);
      R(() => O(g, e.description)), b(v, h);
    };
    S(u, (v) => {
      e.description && v(d);
    });
  }
  R(() => {
    E(n, "for", e.id), E(i, "id", e.id), E(i, "name", e.name), i.disabled = a(), O(o, e.label);
  }), J("change", i, function(...v) {
    e.onchange?.apply(this, v);
  }), Kn(i, r), b(t, n), oe();
}
me(["change"]);
var ps = /* @__PURE__ */ x('<span class="sc-field__required" aria-hidden="true">*</span>'), xs = /* @__PURE__ */ x('<label class="sc-field__label"> <!></label>'), Ts = /* @__PURE__ */ x('<p class="sc-field__hint"> </p>'), ks = /* @__PURE__ */ x('<p class="sc-field__error" role="alert"><!> </p>'), Rs = /* @__PURE__ */ x('<div class="sc-field"><!> <!> <!> <!></div>');
function xu(t, e) {
  let r = A(e, "required", 3, !1);
  const a = /* @__PURE__ */ U(() => e.forId ? `${e.forId}-hint` : void 0), n = /* @__PURE__ */ U(() => e.forId ? `${e.forId}-error` : void 0);
  var i = Rs(), l = w(i);
  {
    var c = (g) => {
      var f = xs(), _ = w(f), m = y(_);
      {
        var C = (T) => {
          var k = ps();
          b(T, k);
        };
        S(m, (T) => {
          r() && T(C);
        });
      }
      R(() => {
        E(f, "for", e.forId), O(_, `${e.label ?? ""} `);
      }), b(g, f);
    };
    S(l, (g) => {
      e.label && g(c);
    });
  }
  var o = y(l, 2);
  ge(o, () => e.children ?? De);
  var u = y(o, 2);
  {
    var d = (g) => {
      var f = Ts(), _ = H(f, !0);
      R(() => {
        E(f, "id", s(a)), O(_, e.hint);
      }), b(g, f);
    };
    S(u, (g) => {
      e.hint && !e.error && g(d);
    });
  }
  var v = y(u, 2);
  {
    var h = (g) => {
      var f = ks(), _ = w(f);
      le(_, { name: "alert-circle", size: 14 });
      var m = y(_);
      R(() => {
        E(f, "id", s(n)), O(m, ` ${e.error ?? ""}`);
      }), b(g, f);
    };
    S(v, (g) => {
      e.error && g(h);
    });
  }
  b(t, i);
}
var Cs = /* @__PURE__ */ x("<span> </span>"), Ya = /* @__PURE__ */ x('<p class="sc-field__error" role="alert"><!> </p>'), As = /* @__PURE__ */ x('<div class="sc-field"><label class="sc-field__label"> </label> <div class="sc-upload"><!> <input type="file"/> <!></div> <!> <!></div>');
function Tu(t, e) {
  se(e, !0);
  let r = A(e, "id", 19, () => Wn("upload")), a = A(e, "label", 3, "Berkas"), n = A(e, "multiple", 3, !1), i = A(e, "disabled", 3, !1), l = /* @__PURE__ */ ue(null);
  function c(p) {
    const F = p.currentTarget, D = Array.from(F.files ?? []);
    if (X(l, null), e.maxSize !== void 0) {
      const z = D.find((B) => B.size > e.maxSize);
      if (z) {
        X(l, `${z.name} melebihi batas ${Math.round(e.maxSize / 1024)} KB.`), F.value = "";
        return;
      }
    }
    e.onchange?.(D);
  }
  var o = As(), u = w(o), d = H(u, !0), v = y(u, 2), h = w(v);
  le(h, { name: "upload", size: 20 });
  var g = y(h, 2), f = y(g, 2);
  {
    var _ = (p) => {
      var F = Cs(), D = H(F, !0);
      R(() => O(D, e.hint)), b(p, F);
    };
    S(f, (p) => {
      e.hint && p(_);
    });
  }
  var m = y(v, 2);
  {
    var C = (p) => {
      var F = Ya(), D = w(F);
      le(D, { name: "alert-circle", size: 14 });
      var z = y(D, 1, !0);
      R(() => O(z, s(l))), b(p, F);
    };
    S(m, (p) => {
      s(l) && p(C);
    });
  }
  var T = y(m, 2);
  {
    var k = (p) => {
      var F = Ya(), D = w(F);
      le(D, { name: "alert-circle", size: 14 });
      var z = y(D, 1, !0);
      R(() => O(z, e.error)), b(p, F);
    };
    S(T, (p) => {
      e.error && p(k);
    });
  }
  R(() => {
    E(u, "for", r()), O(d, a()), E(g, "id", r()), E(g, "accept", e.accept), g.multiple = n(), g.disabled = i();
  }), J("change", g, c), b(t, o), oe();
}
me(["change"]);
var Ss = /* @__PURE__ */ x("<span><!></span>");
function Zn(t, e) {
  se(e, !0);
  let r = A(e, "tone", 3, "neutral"), a = A(e, "variant", 3, "soft");
  const n = /* @__PURE__ */ U(() => qe("sc-badge", r() !== "neutral" && `sc-badge--${r()}`, a() === "outline" && "sc-badge--outline"));
  var i = Ss(), l = w(i);
  ge(l, () => e.children ?? De), R(() => ke(i, 1, Le(s(n)))), b(t, i), oe();
}
var Ds = /* @__PURE__ */ x("<img/>"), Ns = /* @__PURE__ */ x('<span aria-hidden="true"> </span> <span class="sc-visually-hidden"> </span>', 1), Fs = /* @__PURE__ */ x("<span><!></span>");
function Ms(t, e) {
  se(e, !0);
  let r = A(e, "size", 3, "md");
  const a = /* @__PURE__ */ U(() => e.name.trim().split(/\s+/).slice(0, 2).map((o) => o.charAt(0).toUpperCase()).join(""));
  var n = Fs(), i = w(n);
  {
    var l = (o) => {
      var u = Ds();
      R(() => {
        E(u, "src", e.src), E(u, "alt", e.alt ?? e.name);
      }), b(o, u);
    }, c = (o) => {
      var u = Ns(), d = de(u), v = H(d, !0), h = y(d, 2), g = H(h, !0);
      R(() => {
        O(v, s(a)), O(g, e.alt ?? e.name);
      }), b(o, u);
    };
    S(i, (o) => {
      e.src ? o(l) : o(c, -1);
    });
  }
  R((o) => ke(n, 1, o), [
    () => Le(qe("sc-avatar", r() !== "md" && `sc-avatar--${r()}`))
  ]), b(t, n), oe();
}
var Os = /* @__PURE__ */ x('<h2 class="sc-card__title"> </h2>'), Is = /* @__PURE__ */ x('<p class="sc-card__description"> </p>'), Ls = /* @__PURE__ */ x("<div><!></div>"), Ps = /* @__PURE__ */ x('<header class="sc-card__header"><div><!> <!></div> <!></header>'), Ys = /* @__PURE__ */ x('<div class="sc-card__body"><!></div>'), Vs = /* @__PURE__ */ x('<footer class="sc-card__footer"><!></footer>'), Bs = /* @__PURE__ */ x("<section><!> <!> <!></section>");
function zs(t, e) {
  se(e, !0);
  let r = A(e, "glass", 3, !1), a = A(e, "flush", 3, !1), n = A(e, "padding", 3, !0);
  var i = Bs(), l = w(i);
  {
    var c = (h) => {
      var g = Ps(), f = w(g), _ = w(f);
      {
        var m = (F) => {
          var D = Os(), z = H(D, !0);
          R(() => O(z, e.title)), b(F, D);
        };
        S(_, (F) => {
          e.title && F(m);
        });
      }
      var C = y(_, 2);
      {
        var T = (F) => {
          var D = Is(), z = H(D, !0);
          R(() => O(z, e.description)), b(F, D);
        };
        S(C, (F) => {
          e.description && F(T);
        });
      }
      var k = y(f, 2);
      {
        var p = (F) => {
          var D = Ls(), z = w(D);
          ge(z, () => e.actions), b(F, D);
        };
        S(k, (F) => {
          e.actions && F(p);
        });
      }
      b(h, g);
    };
    S(l, (h) => {
      (e.title || e.description || e.actions) && h(c);
    });
  }
  var o = y(l, 2);
  {
    var u = (h) => {
      var g = Ys(), f = w(g);
      ge(f, () => e.children), b(h, g);
    };
    S(o, (h) => {
      e.children && h(u);
    });
  }
  var d = y(o, 2);
  {
    var v = (h) => {
      var g = Vs(), f = w(g);
      ge(f, () => e.footer), b(h, g);
    };
    S(d, (h) => {
      e.footer && h(v);
    });
  }
  R(
    (h) => {
      ke(i, 1, h), Ie(i, n() ? void 0 : "padding:0");
    },
    [
      () => Le(qe("sc-card", r() && "sc-card--glass", a() && "sc-card--flush", e.class))
    ]
  ), b(t, i), oe();
}
var Hs = /* @__PURE__ */ x('<hr class="sc-divider sc-divider--vertical" aria-orientation="vertical"/>'), Us = /* @__PURE__ */ x('<hr class="sc-divider"/>');
function ku(t, e) {
  let r = A(e, "vertical", 3, !1);
  var a = Ce(), n = de(a);
  {
    var i = (c) => {
      var o = Hs();
      R(() => E(o, "aria-label", e.label)), b(c, o);
    }, l = (c) => {
      var o = Us();
      R(() => E(o, "aria-label", e.label)), b(c, o);
    };
    S(n, (c) => {
      r() ? c(i) : c(l, -1);
    });
  }
  b(t, a);
}
var qs = /* @__PURE__ */ x('<span class="sc-tooltip__bubble" role="tooltip"> </span>'), Gs = /* @__PURE__ */ x('<span class="sc-tooltip" role="presentation"><span><!></span> <!></span>');
function Ru(t, e) {
  se(e, !0);
  const r = Wn("tooltip");
  let a = /* @__PURE__ */ ue(!1);
  var n = Gs(), i = w(n), l = w(i);
  ge(l, () => e.children ?? De);
  var c = y(i, 2);
  {
    var o = (u) => {
      var d = qs(), v = H(d, !0);
      R(() => {
        E(d, "id", r), O(v, e.text);
      }), b(u, d);
    };
    S(c, (u) => {
      s(a) && u(o);
    });
  }
  R(() => E(i, "aria-describedby", s(a) ? r : void 0)), Je("mouseenter", n, () => X(a, !0)), Je("mouseleave", n, () => X(a, !1)), J("focusin", n, () => X(a, !0)), J("focusout", n, () => X(a, !1)), b(t, n), oe();
}
me(["focusin", "focusout"]);
var js = /* @__PURE__ */ x('<p class="sc-alert__title"> </p>'), Ks = /* @__PURE__ */ x('<div class="sc-alert__body"><!></div>'), Ws = /* @__PURE__ */ x('<button type="button" class="sc-btn sc-btn--ghost sc-btn--icon sc-btn--sm" aria-label="Tutup notifikasi"><!></button>'), Zs = /* @__PURE__ */ x('<div><!> <div style="flex:1"><!> <!></div> <!></div>');
function Cu(t, e) {
  se(e, !0);
  let r = A(e, "tone", 3, "info"), a = A(e, "dismissible", 3, !1);
  const n = {
    info: "info",
    success: "check-circle",
    warning: "alert-triangle",
    danger: "alert-circle"
  };
  var i = Zs(), l = w(i);
  le(l, {
    get name() {
      return n[r()];
    },
    size: 18
  });
  var c = y(l, 2), o = w(c);
  {
    var u = (f) => {
      var _ = js(), m = H(_, !0);
      R(() => O(m, e.title)), b(f, _);
    };
    S(o, (f) => {
      e.title && f(u);
    });
  }
  var d = y(o, 2);
  {
    var v = (f) => {
      var _ = Ks(), m = w(_);
      ge(m, () => e.children), b(f, _);
    };
    S(d, (f) => {
      e.children && f(v);
    });
  }
  var h = y(c, 2);
  {
    var g = (f) => {
      var _ = Ws(), m = w(_);
      le(m, { name: "x", size: 14 }), J("click", _, function(...C) {
        e.ondismiss?.apply(this, C);
      }), b(f, _);
    };
    S(h, (f) => {
      a() && f(g);
    });
  }
  R(
    (f) => {
      ke(i, 1, f), E(i, "role", r() === "danger" ? "alert" : "status");
    },
    [
      () => Le(qe("sc-alert", r() !== "info" && `sc-alert--${r()}`))
    ]
  ), b(t, i), oe();
}
me(["click"]);
let Xs = 0;
class Js {
  #t = /* @__PURE__ */ ue($e([]));
  get items() {
    return s(this.#t);
  }
  set items(e) {
    X(this.#t, e, !0);
  }
  #r = /* @__PURE__ */ new Map();
  push(e) {
    const r = ++Xs, a = {
      id: r,
      title: e.title,
      message: e.message,
      tone: e.tone ?? "info",
      duration: e.duration ?? 5e3
    };
    return this.items = [...this.items, a].slice(-5), a.duration > 0 && typeof setTimeout == "function" && this.#r.set(r, setTimeout(() => this.dismiss(r), a.duration)), r;
  }
  success(e, r, a) {
    return this.push({ title: e, message: r, tone: "success", duration: a });
  }
  info(e, r, a) {
    return this.push({ title: e, message: r, tone: "info", duration: a });
  }
  warning(e, r, a) {
    return this.push({ title: e, message: r, tone: "warning", duration: a });
  }
  error(e, r, a) {
    return this.push({ title: e, message: r, tone: "danger", duration: a ?? 8e3 });
  }
  dismiss(e) {
    const r = this.#r.get(e);
    r !== void 0 && (clearTimeout(r), this.#r.delete(e)), this.items = this.items.filter((a) => a.id !== e);
  }
  clear() {
    for (const e of this.#r.values())
      clearTimeout(e);
    this.#r.clear(), this.items = [];
  }
  get count() {
    return this.items.length;
  }
}
const Va = new Js();
class Qs {
  #t = /* @__PURE__ */ ue($e([]));
  get items() {
    return s(this.#t);
  }
  set items(e) {
    X(this.#t, e, !0);
  }
  set(e) {
    this.items = e;
  }
  add(e) {
    this.items = [e, ...this.items];
  }
  markRead(e) {
    this.items = this.items.map((r) => r.id === e ? { ...r, read: !0 } : r);
  }
  markAllRead() {
    this.items = this.items.map((e) => ({ ...e, read: !0 }));
  }
  remove(e) {
    this.items = this.items.filter((r) => r.id !== e);
  }
  clear() {
    this.items = [];
  }
  get unread() {
    return this.items.filter((e) => e.read !== !0).length;
  }
}
const ot = new Qs();
var $s = /* @__PURE__ */ x('<p class="sc-toast__message"> </p>'), eo = /* @__PURE__ */ x('<div role="status"><!> <div class="sc-toast__content"><p class="sc-toast__title"> </p> <!></div> <button type="button" class="sc-btn sc-btn--ghost sc-btn--icon sc-btn--sm" aria-label="Tutup notifikasi"><!></button></div>'), to = /* @__PURE__ */ x('<div class="sc-toast-host" aria-live="polite" aria-atomic="false"></div>');
function ro(t, e) {
  se(e, !0);
  const r = {
    info: "info",
    success: "check-circle",
    warning: "alert-triangle",
    danger: "alert-circle"
  };
  var a = to();
  fe(a, 21, () => Va.items, (n) => n.id, (n, i) => {
    var l = eo(), c = w(l);
    le(c, {
      get name() {
        return r[s(i).tone];
      },
      size: 18
    });
    var o = y(c, 2), u = w(o), d = H(u, !0), v = y(u, 2);
    {
      var h = (_) => {
        var m = $s(), C = H(m, !0);
        R(() => O(C, s(i).message)), b(_, m);
      };
      S(v, (_) => {
        s(i).message && _(h);
      });
    }
    var g = y(o, 2), f = w(g);
    le(f, { name: "x", size: 14 }), R(() => {
      ke(l, 1, `sc-toast sc-toast--${s(i).tone ?? ""}`), O(d, s(i).title);
    }), J("click", g, () => Va.dismiss(s(i).id)), b(n, l);
  }), b(t, a), oe();
}
me(["click"]);
var ao = /* @__PURE__ */ x('<p class="sc-dialog__description" id="sc-dialog-description"> </p>'), no = /* @__PURE__ */ x("<div><!></div>"), Ba = /* @__PURE__ */ x('<div class="sc-dialog__actions"><!></div>'), io = /* @__PURE__ */ x('<div class="sc-overlay sc-overlay--center" role="presentation"><div class="sc-dialog" role="dialog" aria-modal="true" aria-labelledby="sc-dialog-title"><div class="sc-card__header"><div><h2 class="sc-dialog__title" id="sc-dialog-title"> </h2> <!></div> <!></div> <!> <!></div></div>');
function Au(t, e) {
  se(e, !0);
  let r = A(e, "open", 15, !1), a = A(e, "size", 3, "md"), n = A(e, "closable", 3, !0), i = /* @__PURE__ */ ue(null);
  const l = { sm: "24rem", md: "32rem", lg: "44rem" };
  Ct(() => {
    if (!r())
      return;
    const v = document.body.style.overflow;
    return document.body.style.overflow = "hidden", s(i)?.querySelector("button, [href], input, select, textarea")?.focus(), () => {
      document.body.style.overflow = v;
    };
  });
  function c(v) {
    v.key === "Escape" && r() && n() && r(!1);
  }
  var o = Ce();
  Je("keydown", rt, c);
  var u = de(o);
  {
    var d = (v) => {
      var h = io(), g = w(h), f = w(g), _ = w(f), m = w(_), C = H(m, !0), T = y(m, 2);
      {
        var k = (P) => {
          var K = ao(), G = H(K, !0);
          R(() => O(G, e.description)), b(P, K);
        };
        S(T, (P) => {
          e.description && P(k);
        });
      }
      var p = y(_, 2);
      {
        var F = (P) => {
          yr(P, {
            variant: "ghost",
            size: "sm",
            iconOnly: !0,
            ariaLabel: "Tutup dialog",
            onclick: () => r(!1),
            children: (K, G) => {
              le(K, { name: "x", size: 16 });
            },
            $$slots: { default: !0 }
          });
        };
        S(p, (P) => {
          n() && P(F);
        });
      }
      var D = y(f, 2);
      {
        var z = (P) => {
          var K = no(), G = w(K);
          ge(G, () => e.children), b(P, K);
        };
        S(D, (P) => {
          e.children && P(z);
        });
      }
      var B = y(D, 2);
      {
        var j = (P) => {
          var K = Ba(), G = w(K);
          ge(G, () => e.footer), b(P, K);
        }, L = (P) => {
          var K = Ba(), G = w(K);
          yr(G, {
            variant: "secondary",
            onclick: () => r(!1),
            children: (V, M) => {
              var q = ft("Tutup");
              b(V, q);
            },
            $$slots: { default: !0 }
          }), b(P, K);
        };
        S(B, (P) => {
          e.footer ? P(j) : P(L, -1);
        });
      }
      Dr(g, (P) => X(i, P), () => s(i)), R(() => {
        E(g, "aria-describedby", e.description ? "sc-dialog-description" : void 0), Ie(g, `width:min(${l[a()] ?? ""}, 100%)`), O(C, e.title);
      }), J("click", h, (P) => {
        n() && P.target === P.currentTarget && r(!1);
      }), b(v, h);
    };
    S(u, (v) => {
      r() && v(d);
    });
  }
  b(t, o), oe();
}
me(["click"]);
var lo = /* @__PURE__ */ x('<div class="sc-dialog__actions"><!></div>'), so = /* @__PURE__ */ x('<div class="sc-overlay" role="presentation"><div role="dialog" aria-modal="true" aria-labelledby="sc-drawer-title" style="z-index:var(--sc-z-dialog)"><div class="sc-card__header"><h2 class="sc-dialog__title" id="sc-drawer-title"> </h2> <!></div> <div style="flex:1;overflow-y:auto;display:flex;flex-direction:column;gap:1rem"><!></div> <!></div></div>');
function Su(t, e) {
  se(e, !0);
  let r = A(e, "open", 15, !1), a = A(e, "side", 3, "left");
  function n(o) {
    o.key === "Escape" && r() && r(!1);
  }
  var i = Ce();
  Je("keydown", rt, n);
  var l = de(i);
  {
    var c = (o) => {
      var u = so(), d = w(u);
      let v;
      var h = w(d), g = w(h), f = H(g, !0), _ = y(g, 2);
      yr(_, {
        variant: "ghost",
        size: "sm",
        iconOnly: !0,
        ariaLabel: "Tutup panel",
        onclick: () => r(!1),
        children: (p, F) => {
          le(p, { name: "x", size: 16 });
        },
        $$slots: { default: !0 }
      });
      var m = y(h, 2), C = w(m);
      ge(C, () => e.children ?? De);
      var T = y(m, 2);
      {
        var k = (p) => {
          var F = lo(), D = w(F);
          ge(D, () => e.footer), b(p, F);
        };
        S(T, (p) => {
          e.footer && p(k);
        });
      }
      R(() => {
        v = ke(d, 1, "sc-drawer", null, v, { "sc-drawer--right": a() === "right" }), O(f, e.title);
      }), J("click", u, (p) => {
        p.target === p.currentTarget && r(!1);
      }), b(o, u);
    };
    S(l, (o) => {
      r() && o(c);
    });
  }
  b(t, i), oe();
}
me(["click"]);
var oo = /* @__PURE__ */ x('<p class="sc-field__hint"> </p>'), co = /* @__PURE__ */ x('<div><div class="sc-progress__bar" role="progressbar"></div></div> <!>', 1);
function Du(t, e) {
  se(e, !0);
  let r = A(e, "max", 3, 100), a = A(e, "tone", 3, "accent"), n = A(e, "showValue", 3, !1);
  const i = /* @__PURE__ */ U(() => Math.max(0, Math.min(100, r() === 0 ? 0 : e.value / r() * 100)));
  var l = co(), c = de(l), o = w(c);
  E(o, "aria-valuemin", 0);
  var u = y(c, 2);
  {
    var d = (v) => {
      var h = oo(), g = H(h);
      R((f) => O(g, `${f ?? ""}% dari ${r() ?? ""}`), [() => Math.round(s(i))]), b(v, h);
    };
    S(u, (v) => {
      n() && v(d);
    });
  }
  R(
    (v, h) => {
      ke(c, 1, v), E(o, "aria-valuenow", h), E(o, "aria-valuemax", r()), E(o, "aria-label", e.label ?? "Progres"), Ie(o, `width:${s(i) ?? ""}%`);
    },
    [
      () => Le(qe("sc-progress", a() !== "accent" && `sc-progress--${a()}`)),
      () => Math.round(e.value)
    ]
  ), b(t, l), oe();
}
var uo = /* @__PURE__ */ x('<span class="sc-skeleton" role="status"></span>'), fo = /* @__PURE__ */ x('<span class="sc-skeleton"></span>'), vo = /* @__PURE__ */ x('<div role="status" aria-busy="true" style="display:flex;flex-direction:column;gap:.5rem"></div>');
function _o(t, e) {
  let r = A(e, "width", 3, "100%"), a = A(e, "height", 3, "1rem"), n = A(e, "lines", 3, 1), i = A(e, "circle", 3, !1), l = A(e, "label", 3, "Memuat");
  var c = Ce(), o = de(c);
  {
    var u = (v) => {
      var h = uo();
      R(() => {
        Ie(h, `width:${r() ?? ""};height:${a() ?? ""};border-radius:var(--sc-radius-full)`), E(h, "aria-label", l());
      }), b(v, h);
    }, d = (v) => {
      var h = vo();
      fe(h, 21, () => Array(n()), At, (g, f, _) => {
        var m = fo();
        R(() => Ie(m, `width:${(_ === n() - 1 && n() > 1 ? "65%" : r()) ?? ""};height:${a() ?? ""}`)), b(g, m);
      }), R(() => E(h, "aria-label", l())), b(v, h);
    };
    S(o, (v) => {
      i() ? v(u) : v(d, -1);
    });
  }
  b(t, c);
}
var ho = /* @__PURE__ */ x('<p class="sc-empty__description"> </p>'), go = /* @__PURE__ */ x('<div class="sc-empty" role="status"><span class="sc-empty__icon"><!></span> <p class="sc-empty__title"> </p> <!> <!></div>');
function mo(t, e) {
  let r = A(e, "icon", 3, "folder");
  var a = go(), n = w(a), i = w(n);
  le(i, {
    get name() {
      return r();
    },
    size: 22
  });
  var l = y(n, 2), c = H(l, !0), o = y(l, 2);
  {
    var u = (h) => {
      var g = ho(), f = H(g, !0);
      R(() => O(f, e.description)), b(h, g);
    };
    S(o, (h) => {
      e.description && h(u);
    });
  }
  var d = y(o, 2);
  {
    var v = (h) => {
      var g = Ce(), f = de(g);
      ge(f, () => e.action), b(h, g);
    };
    S(d, (h) => {
      e.action && h(v);
    });
  }
  R(() => O(c, e.title)), b(t, a);
}
var bo = /* @__PURE__ */ x('<span class="sc-badge sc-badge--accent"> </span>'), Eo = /* @__PURE__ */ x('<button type="button" class="sc-tab" role="tab"> <!></button>'), yo = /* @__PURE__ */ x('<div class="sc-tabs" role="tablist"></div> <div role="tabpanel" tabindex="0" style="padding-top:1rem"><!></div>', 1);
function Nu(t, e) {
  se(e, !0);
  let r = A(e, "value", 15, ""), a = A(e, "label", 3, "Tab");
  const n = /* @__PURE__ */ U(() => r() === "" ? e.tabs[0]?.id ?? "" : r());
  function i(v) {
    r(v);
  }
  function l(v, h) {
    if (v.key !== "ArrowRight" && v.key !== "ArrowLeft")
      return;
    v.preventDefault();
    const g = v.key === "ArrowRight" ? 1 : -1, f = e.tabs[(h + g + e.tabs.length) % e.tabs.length];
    i(f.id), document.getElementById(`sc-tab-${f.id}`)?.focus();
  }
  var c = yo(), o = de(c);
  fe(o, 23, () => e.tabs, (v) => v.id, (v, h, g) => {
    var f = Eo(), _ = w(f), m = y(_);
    {
      var C = (T) => {
        var k = bo(), p = H(k, !0);
        R(() => O(p, s(h).badge)), b(T, k);
      };
      S(m, (T) => {
        s(h).badge !== void 0 && T(C);
      });
    }
    R(() => {
      E(f, "id", `sc-tab-${s(h).id}`), E(f, "aria-selected", s(n) === s(h).id), E(f, "aria-controls", `sc-tabpanel-${s(h).id}`), E(f, "tabindex", s(n) === s(h).id ? 0 : -1), O(_, `${s(h).label ?? ""} `);
    }), J("click", f, () => i(s(h).id)), J("keydown", f, (T) => l(T, s(g))), b(v, f);
  });
  var u = y(o, 2), d = w(u);
  ge(d, () => e.children ?? De, () => s(n)), R(() => {
    E(o, "aria-label", a()), E(u, "id", `sc-tabpanel-${s(n)}`), E(u, "aria-labelledby", `sc-tab-${s(n)}`);
  }), b(t, c), oe();
}
me(["click", "keydown"]);
var wo = /* @__PURE__ */ x("<a> </a>"), po = /* @__PURE__ */ x('<span class="sc-breadcrumb__current"> </span>'), xo = /* @__PURE__ */ x('<li style="display:inline-flex;align-items:center;gap:.25rem"><!> <!></li>'), To = /* @__PURE__ */ x('<nav><ol class="sc-breadcrumb"></ol></nav>');
function ko(t, e) {
  se(e, !0);
  let r = A(e, "label", 3, "Breadcrumb");
  var a = To(), n = w(a);
  fe(n, 23, () => e.items, (i, l) => i.label + l, (i, l, c) => {
    var o = xo(), u = w(o);
    {
      var d = (f) => {
        var _ = wo(), m = H(_, !0);
        R(() => {
          E(_, "href", s(l).href), O(m, s(l).label);
        }), b(f, _);
      }, v = (f) => {
        var _ = po(), m = H(_, !0);
        R(() => {
          E(_, "aria-current", s(c) === e.items.length - 1 ? "page" : void 0), O(m, s(l).label);
        }), b(f, _);
      };
      S(u, (f) => {
        s(l).href && s(c) < e.items.length - 1 ? f(d) : f(v, -1);
      });
    }
    var h = y(u, 2);
    {
      var g = (f) => {
        le(f, { name: "chevron-right", size: 12 });
      };
      S(h, (f) => {
        s(c) < e.items.length - 1 && f(g);
      });
    }
    b(i, o);
  }), R(() => E(a, "aria-label", r())), b(t, a), oe();
}
var Ro = /* @__PURE__ */ x('<span class="sc-pagination__page" aria-hidden="true">…</span>'), Co = /* @__PURE__ */ x('<button type="button" class="sc-pagination__page"> </button>'), Ao = /* @__PURE__ */ x('<nav class="sc-pagination"><button type="button" class="sc-pagination__page" aria-label="Halaman sebelumnya"><!></button> <!> <button type="button" class="sc-pagination__page" aria-label="Halaman berikutnya"><!></button></nav>');
function So(t, e) {
  se(e, !0);
  let r = A(e, "page", 15, 1), a = A(e, "label", 3, "Pagination"), n = A(e, "siblings", 3, 1);
  const i = /* @__PURE__ */ U(() => Math.max(1, e.pages)), l = /* @__PURE__ */ U(() => {
    const f = [], _ = Math.max(2, r() - n()), m = Math.min(s(i) - 1, r() + n());
    f.push(1), _ > 2 && f.push("gap");
    for (let C = _; C <= m; C += 1) f.push(C);
    return m < s(i) - 1 && f.push("gap"), s(i) > 1 && f.push(s(i)), f;
  });
  function c(f) {
    f >= 1 && f <= s(i) && r(f);
  }
  var o = Ao(), u = w(o), d = w(u);
  le(d, { name: "chevron-left", size: 14 });
  var v = y(u, 2);
  fe(v, 17, () => s(l), At, (f, _) => {
    var m = Ce(), C = de(m);
    {
      var T = (p) => {
        var F = Ro();
        b(p, F);
      }, k = (p) => {
        var F = Co(), D = H(F, !0);
        R(() => {
          E(F, "aria-current", s(_) === r() ? "page" : void 0), E(F, "aria-label", `Halaman ${s(_)}`), O(D, s(_));
        }), J("click", F, () => c(s(_))), b(p, F);
      };
      S(C, (p) => {
        s(_) === "gap" ? p(T) : p(k, -1);
      });
    }
    b(f, m);
  });
  var h = y(v, 2), g = w(h);
  le(g, { name: "chevron-right", size: 14 }), R(() => {
    E(o, "aria-label", a()), u.disabled = r() <= 1, h.disabled = r() >= s(i);
  }), J("click", u, () => c(r() - 1)), J("click", h, () => c(r() + 1)), b(t, o), oe();
}
me(["click"]);
var Do = /* @__PURE__ */ x(" <!>", 1), No = /* @__PURE__ */ x('<div class="sc-menu__separator" role="separator"></div>'), Fo = /* @__PURE__ */ x('<div class="sc-menu__label"> </div>'), Mo = /* @__PURE__ */ x('<a role="menuitem"><!> </a>'), Oo = /* @__PURE__ */ x('<button type="button" role="menuitem"><!> </button>'), Io = /* @__PURE__ */ x('<div class="sc-menu__panel" role="menu"></div>'), Lo = /* @__PURE__ */ x('<div class="sc-menu"><button type="button" aria-haspopup="menu"><!></button> <!></div>');
function Po(t, e) {
  se(e, !0);
  let r = A(e, "align", 3, "right"), a = /* @__PURE__ */ ue(!1), n = /* @__PURE__ */ ue(null);
  function i() {
    X(a, !1);
  }
  function l(_) {
    s(a) && s(n) !== null && !s(n).contains(_.target) && i();
  }
  function c(_) {
    _.key === "Escape" && s(a) && i();
  }
  var o = Lo();
  Je("click", rt, l), Je("keydown", rt, c);
  var u = w(o), d = w(u);
  {
    var v = (_) => {
      var m = Ce(), C = de(m);
      ge(C, () => e.trigger), b(_, m);
    }, h = (_) => {
      var m = Do(), C = de(m), T = y(C);
      le(T, { name: "chevron-down", size: 14 }), R(() => O(C, `${e.label ?? ""} `)), b(_, m);
    };
    S(d, (_) => {
      e.trigger ? _(v) : _(h, -1);
    });
  }
  var g = y(u, 2);
  {
    var f = (_) => {
      var m = Io();
      fe(m, 21, () => e.items, At, (C, T) => {
        var k = Ce(), p = de(k);
        {
          var F = (B) => {
            var j = No();
            b(B, j);
          }, D = (B) => {
            var j = Fo(), L = H(j, !0);
            R(() => O(L, s(T).heading)), b(B, j);
          }, z = (B) => {
            var j = Ce(), L = de(j);
            {
              var P = (G) => {
                var V = Mo();
                let M;
                var q = w(V);
                {
                  var Z = (Q) => {
                    le(Q, {
                      get name() {
                        return s(T).icon;
                      },
                      size: 16
                    });
                  };
                  S(q, (Q) => {
                    s(T).icon && Q(Z);
                  });
                }
                var $ = y(q);
                R(() => {
                  M = ke(V, 1, "sc-menu__item", null, M, { "sc-menu__item--danger": s(T).danger }), E(V, "href", s(T).href), O($, ` ${s(T).label ?? ""}`);
                }), J("click", V, i), b(G, V);
              }, K = (G) => {
                var V = Oo();
                let M;
                var q = w(V);
                {
                  var Z = (Q) => {
                    le(Q, {
                      get name() {
                        return s(T).icon;
                      },
                      size: 16
                    });
                  };
                  S(q, (Q) => {
                    s(T).icon && Q(Z);
                  });
                }
                var $ = y(q);
                R(() => {
                  M = ke(V, 1, "sc-menu__item", null, M, { "sc-menu__item--danger": s(T).danger }), V.disabled = s(T).disabled, O($, ` ${s(T).label ?? ""}`);
                }), J("click", V, () => {
                  s(T).onSelect?.(), i();
                }), b(G, V);
              };
              S(L, (G) => {
                s(T).href ? G(P) : G(K, -1);
              });
            }
            b(B, j);
          };
          S(p, (B) => {
            s(T) === "separator" ? B(F) : "heading" in s(T) ? B(D, 1) : B(z, -1);
          });
        }
        b(C, k);
      }), R(() => {
        E(m, "aria-label", e.label), Ie(m, r() === "left" ? "left:0;right:auto" : void 0);
      }), b(_, m);
    };
    S(g, (_) => {
      s(a) && _(f);
    });
  }
  Dr(o, (_) => X(n, _), () => s(n)), R(
    (_) => {
      ke(u, 1, _), E(u, "aria-expanded", s(a)), E(u, "aria-label", e.label);
    },
    [
      () => Le(qe("sc-btn", e.trigger ? "sc-btn--ghost" : "sc-btn--secondary"))
    ]
  ), J("click", u, () => X(a, !s(a))), b(t, o), oe();
}
me(["click"]);
var Yo = /* @__PURE__ */ x('<p class="sc-command__empty"> </p>'), Vo = /* @__PURE__ */ x("<small> </small>"), Bo = /* @__PURE__ */ x('<li class="sc-command__item" role="option" tabindex="-1"><!> <span> </span> <!></li>'), zo = /* @__PURE__ */ x('<li role="presentation"><div class="sc-menu__label"> </div> <ul style="margin:0;padding:0;list-style:none"></ul></li>'), Ho = /* @__PURE__ */ x('<ul class="sc-command__list" role="listbox" aria-label="Hasil"></ul>'), Uo = /* @__PURE__ */ x('<div class="sc-overlay sc-overlay--center" role="presentation" style="align-items:flex-start;padding-top:12vh"><div class="sc-command" role="dialog" aria-modal="true"><div class="sc-command__search"><!> <input class="sc-command__input" type="search"/> <span class="sc-kbd">Esc</span></div> <!></div></div>');
function qo(t, e) {
  se(e, !0);
  let r = A(e, "open", 15, !1), a = A(e, "placeholder", 3, "Cari halaman, aksi, atau pengaturan…"), n = A(e, "label", 3, "Command palette"), i = /* @__PURE__ */ ue(""), l = /* @__PURE__ */ ue(0), c = /* @__PURE__ */ ue(null);
  const o = /* @__PURE__ */ U(() => {
    const _ = s(i).trim().toLowerCase();
    return _ === "" ? e.items : e.items.filter((m) => `${m.label} ${m.group ?? ""} ${m.keywords ?? ""}`.toLowerCase().includes(_));
  }), u = /* @__PURE__ */ U(() => {
    const _ = /* @__PURE__ */ new Map();
    for (const m of s(o)) {
      const C = m.group ?? "Umum";
      _.set(C, [..._.get(C) ?? [], m]);
    }
    return [..._.entries()];
  });
  Ct(() => {
    r() && (X(i, ""), X(l, 0), s(c)?.focus());
  }), Ct(() => {
    X(l, 0);
  });
  function d(_) {
    _.onSelect?.(), r(!1);
  }
  function v(_) {
    if (r()) {
      if (_.key === "Escape")
        r(!1);
      else if (_.key === "ArrowDown")
        _.preventDefault(), X(l, Math.min(s(l) + 1, s(o).length - 1), !0);
      else if (_.key === "ArrowUp")
        _.preventDefault(), X(l, Math.max(s(l) - 1, 0), !0);
      else if (_.key === "Enter") {
        _.preventDefault();
        const m = s(o)[s(l)];
        m && d(m);
      }
    }
  }
  var h = Ce();
  Je("keydown", rt, v);
  var g = de(h);
  {
    var f = (_) => {
      var m = Uo(), C = w(m), T = w(C), k = w(T);
      le(k, { name: "search", size: 18 });
      var p = y(k, 2);
      Dr(p, (B) => X(c, B), () => s(c));
      var F = y(T, 2);
      {
        var D = (B) => {
          var j = Yo(), L = H(j);
          R(() => O(L, `Tidak ada hasil untuk “${s(i) ?? ""}”.`)), b(B, j);
        }, z = (B) => {
          var j = Ho();
          fe(j, 21, () => s(u), ([L, P]) => L, (L, P) => {
            var K = /* @__PURE__ */ U(() => pi(s(P), 2));
            let G = () => s(K)[0], V = () => s(K)[1];
            var M = zo(), q = w(M), Z = H(q, !0), $ = y(q, 2);
            fe($, 21, V, (Q) => Q.id, (Q, N) => {
              const Y = /* @__PURE__ */ U(() => s(o).indexOf(s(N)));
              var I = Bo(), W = w(I);
              {
                var re = (we) => {
                  le(we, {
                    get name() {
                      return s(N).icon;
                    },
                    size: 16
                  });
                };
                S(W, (we) => {
                  s(N).icon && we(re);
                });
              }
              var ae = y(W, 2), _e = H(ae, !0), ne = y(ae, 2);
              {
                var Ee = (we) => {
                  var Ge = Vo(), yt = H(Ge, !0);
                  R(() => O(yt, s(N).hint)), b(we, Ge);
                };
                S(ne, (we) => {
                  s(N).hint && we(Ee);
                });
              }
              R(() => {
                E(I, "aria-selected", s(Y) === s(l)), O(_e, s(N).label);
              }), Je("mouseenter", I, () => X(l, s(Y), !0)), J("click", I, () => d(s(N))), J("keydown", I, (we) => {
                (we.key === "Enter" || we.key === " ") && (we.preventDefault(), d(s(N)));
              }), b(Q, I);
            }), R(() => O(Z, G())), b(L, M);
          }), b(B, j);
        };
        S(F, (B) => {
          s(o).length === 0 ? B(D) : B(z, -1);
        });
      }
      R(() => {
        E(C, "aria-label", n()), E(p, "placeholder", a()), E(p, "aria-label", a());
      }), J("click", m, (B) => {
        B.target === B.currentTarget && r(!1);
      }), er(p, () => s(i), (B) => X(i, B)), b(_, m);
    };
    S(g, (_) => {
      r() && _(f);
    });
  }
  b(t, h), oe();
}
me(["click", "keydown"]);
var Go = /* @__PURE__ */ x('<label class="sc-visually-hidden" for="sc-table-search"> </label> <div style="position:relative;min-width:12rem"><span style="position:absolute;left:.6rem;top:50%;transform:translateY(-50%);color:var(--sc-color-text-muted)" aria-hidden="true"><!></span> <input id="sc-table-search" class="sc-input sc-input--sm" type="search" style="padding-left:2rem"/></div>', 1), jo = /* @__PURE__ */ x('<label class="sc-check" style="padding:.35rem .5rem"><input type="checkbox"/> <span> </span></label>'), Ko = /* @__PURE__ */ x("<!> Ekspor CSV", 1), Wo = /* @__PURE__ */ x('<div class="sc-table__toolbar"><!> <!> <span class="sc-table__toolbar-spacer"></span> <!> <!> <details class="sc-menu"><summary class="sc-btn sc-btn--secondary sc-btn--sm" style="list-style:none" aria-label="Atur kolom"><!> Kolom</summary> <div class="sc-menu__panel" role="group" aria-label="Visibilitas kolom"></div></details> <!></div>'), Zo = /* @__PURE__ */ x('<div class="sc-table-wrap" style="padding:1rem"><!></div>'), Xo = /* @__PURE__ */ x('<div class="sc-table-wrap"><!></div>'), Jo = /* @__PURE__ */ x("<caption> </caption>"), Qo = /* @__PURE__ */ x('<th style="width:2.5rem"><input type="checkbox" aria-label="Pilih semua baris di halaman ini"/></th>'), $o = /* @__PURE__ */ x('<button type="button" class="sc-table__sort"> <!></button>'), ec = /* @__PURE__ */ x('<th scope="col"><!></th>'), tc = /* @__PURE__ */ x('<th scope="col" style="width:1%"><span class="sc-visually-hidden">Aksi</span></th>'), rc = /* @__PURE__ */ x('<td><input type="checkbox"/></td>'), ac = /* @__PURE__ */ x("<td><!></td>"), nc = /* @__PURE__ */ x('<td style="text-align:right"><!></td>'), ic = /* @__PURE__ */ x("<tr><!><!><!></tr>"), lc = /* @__PURE__ */ x('<div class="sc-table__footer"><span> <!></span> <!></div>'), sc = /* @__PURE__ */ x('<div class="sc-table-wrap"><table class="sc-table"><!><thead><tr><!><!><!></tr></thead><tbody></tbody></table></div> <!>', 1), oc = /* @__PURE__ */ x('<div style="display:flex;flex-direction:column;gap:.75rem"><!> <!></div>');
function Fu(t, e) {
  se(e, !0);
  let r = A(e, "selectable", 3, !1), a = A(e, "searchable", 3, !0), n = A(e, "searchPlaceholder", 3, "Cari…"), i = A(e, "pageSize", 3, 8), l = A(e, "loading", 3, !1), c = A(e, "emptyTitle", 3, "Belum ada data"), o = A(e, "showFooter", 3, !0), u = /* @__PURE__ */ ue(""), d = /* @__PURE__ */ ue(null), v = /* @__PURE__ */ ue("asc"), h = /* @__PURE__ */ ue(1), g = /* @__PURE__ */ ue($e(Bt(() => e.columns.filter((N) => N.visible === !1).map((N) => N.key)))), f = /* @__PURE__ */ ue($e([]));
  const _ = /* @__PURE__ */ U(() => (N, Y) => e.rowKey ? e.rowKey(N, Y) : String(N.id ?? Y)), m = /* @__PURE__ */ U(() => e.columns.filter((N) => !s(g).includes(N.key))), C = /* @__PURE__ */ U(() => {
    const N = s(u).trim().toLowerCase();
    return N === "" ? e.rows : e.rows.filter((Y) => e.columns.some((I) => {
      const W = I.format ? I.format(Y) : Y[I.key];
      return String(W ?? "").toLowerCase().includes(N);
    }));
  }), T = /* @__PURE__ */ U(() => {
    if (s(d) === null)
      return s(C);
    const N = e.columns.find((I) => I.key === s(d));
    if (!N)
      return s(C);
    const Y = s(v) === "asc" ? 1 : -1;
    return [...s(C)].sort((I, W) => {
      const re = N.format ? N.format(I) : I[N.key], ae = N.format ? N.format(W) : W[N.key];
      return typeof re == "number" && typeof ae == "number" ? (re - ae) * Y : String(re ?? "").localeCompare(String(ae ?? ""), "id", { numeric: !0 }) * Y;
    });
  }), k = /* @__PURE__ */ U(() => Math.max(1, Math.ceil(s(T).length / i()))), p = /* @__PURE__ */ U(() => s(T).slice((s(h) - 1) * i(), s(h) * i())), F = /* @__PURE__ */ U(() => e.rows.filter((N, Y) => s(f).includes(s(_)(N, Y)))), D = /* @__PURE__ */ U(() => s(p).length > 0 && s(p).every((N) => s(f).includes(s(_)(N, e.rows.indexOf(N)))));
  Ct(() => {
    s(h) > s(k) && X(h, s(k), !0);
  }), Ct(() => {
    s(u), X(h, 1);
  });
  function z(N, Y) {
    const I = Y.format ? Y.format(N) : N[Y.key];
    return I == null ? "" : String(I);
  }
  function B(N) {
    N.sortable && (s(d) === N.key ? X(v, s(v) === "asc" ? "desc" : "asc", !0) : (X(d, N.key, !0), X(v, "asc")), e.onsort?.(N.key, s(v)));
  }
  function j(N, Y) {
    const I = s(_)(N, Y);
    X(
      f,
      s(f).includes(I) ? s(f).filter((W) => W !== I) : [...s(f), I],
      !0
    );
  }
  function L() {
    const N = s(p).map((Y) => s(_)(Y, e.rows.indexOf(Y)));
    X(
      f,
      s(D) ? s(f).filter((Y) => !N.includes(Y)) : [.../* @__PURE__ */ new Set([...s(f), ...N])],
      !0
    );
  }
  function P(N) {
    X(
      g,
      s(g).includes(N) ? s(g).filter((Y) => Y !== N) : [...s(g), N],
      !0
    );
  }
  function K() {
    if (typeof document > "u")
      return;
    const N = (ae) => `"${ae.replace(/"/g, '""')}"`, Y = [
      s(m).map((ae) => N(ae.header)).join(","),
      ...s(T).map((ae) => s(m).map((_e) => N(z(ae, _e))).join(","))
    ], I = new Blob(["\uFEFF" + Y.join(`\r
`)], { type: "text/csv;charset=utf-8" }), W = URL.createObjectURL(I), re = document.createElement("a");
    re.href = W, re.download = `${e.exportFilename ?? "export"}.csv`, re.click(), URL.revokeObjectURL(W);
  }
  var G = oc(), V = w(G);
  {
    var M = (N) => {
      var Y = Wo(), I = w(Y);
      {
        var W = (Re) => {
          var Pe = Go(), ce = de(Pe), te = H(ce, !0), pe = y(ce, 2), Ye = w(pe), Ve = w(Ye);
          le(Ve, { name: "search", size: 14 });
          var it = y(Ye, 2);
          R(() => {
            O(te, n()), E(it, "placeholder", n());
          }), er(it, () => s(u), (He) => X(u, He)), b(Re, Pe);
        };
        S(I, (Re) => {
          a() && Re(W);
        });
      }
      var re = y(I, 2);
      ge(re, () => e.toolbar ?? De);
      var ae = y(re, 4);
      {
        var _e = (Re) => {
          var Pe = Ce(), ce = de(Pe);
          ge(ce, () => e.bulkActions, () => s(F)), b(Re, Pe);
        };
        S(ae, (Re) => {
          s(f).length > 0 && e.bulkActions && Re(_e);
        });
      }
      var ne = y(ae, 2);
      ge(ne, () => e.toolbarEnd ?? De);
      var Ee = y(ne, 2), we = w(Ee), Ge = w(we);
      le(Ge, { name: "columns", size: 14 });
      var yt = y(we, 2);
      fe(yt, 21, () => e.columns, (Re) => Re.key, (Re, Pe) => {
        var ce = jo(), te = w(ce), pe = y(te, 2), Ye = H(pe, !0);
        R(
          (Ve) => {
            Yr(te, Ve), O(Ye, s(Pe).header);
          },
          [() => !s(g).includes(s(Pe).key)]
        ), J("change", te, () => P(s(Pe).key)), b(Re, ce);
      });
      var Nr = y(Ee, 2);
      {
        var Fr = (Re) => {
          yr(Re, {
            variant: "secondary",
            size: "sm",
            onclick: K,
            children: (Pe, ce) => {
              var te = Ko(), pe = de(te);
              le(pe, { name: "download", size: 14 }), b(Pe, te);
            },
            $$slots: { default: !0 }
          });
        };
        S(Nr, (Re) => {
          e.exportFilename && Re(Fr);
        });
      }
      b(N, Y);
    };
    S(V, (N) => {
      (a() || e.toolbar || e.exportFilename) && N(M);
    });
  }
  var q = y(V, 2);
  {
    var Z = (N) => {
      var Y = Zo(), I = w(Y);
      _o(I, { lines: 5, height: "1.6rem", label: "Memuat tabel" }), b(N, Y);
    }, $ = (N) => {
      var Y = Xo(), I = w(Y);
      mo(I, {
        get title() {
          return c();
        },
        get description() {
          return e.emptyDescription;
        },
        icon: "search"
      }), b(N, Y);
    }, Q = (N) => {
      var Y = sc(), I = de(Y), W = w(I), re = w(W);
      {
        var ae = (ce) => {
          var te = Jo(), pe = H(te, !0);
          R(() => O(pe, e.caption)), b(ce, te);
        };
        S(re, (ce) => {
          e.caption && ce(ae);
        });
      }
      var _e = y(re), ne = w(_e), Ee = w(ne);
      {
        var we = (ce) => {
          var te = Qo(), pe = w(te);
          R(() => Yr(pe, s(D))), J("change", pe, L), b(ce, te);
        };
        S(Ee, (ce) => {
          r() && ce(we);
        });
      }
      var Ge = y(Ee);
      fe(Ge, 17, () => s(m), (ce) => ce.key, (ce, te) => {
        var pe = ec(), Ye = w(pe);
        {
          var Ve = (He) => {
            var je = $o(), Ne = w(je), Qe = y(Ne);
            {
              let Ae = /* @__PURE__ */ U(() => s(d) === s(te).key && s(v) === "desc" ? "arrow-down" : "arrow-up");
              le(Qe, {
                get name() {
                  return s(Ae);
                },
                size: 12
              });
            }
            R(() => O(Ne, `${s(te).header ?? ""} `)), J("click", je, () => B(s(te))), b(He, je);
          }, it = (He) => {
            var je = ft();
            R(() => O(je, s(te).header)), b(He, je);
          };
          S(Ye, (He) => {
            s(te).sortable ? He(Ve) : He(it, -1);
          });
        }
        R(() => {
          Ie(pe, `width:${s(te).width ?? "auto" ?? ""};text-align:${s(te).align ?? "left" ?? ""}`), E(pe, "aria-sort", s(d) === s(te).key ? s(v) === "asc" ? "ascending" : "descending" : void 0);
        }), b(ce, pe);
      });
      var yt = y(Ge);
      {
        var Nr = (ce) => {
          var te = tc();
          b(ce, te);
        };
        S(yt, (ce) => {
          e.rowActions && ce(Nr);
        });
      }
      var Fr = y(_e);
      fe(Fr, 23, () => s(p), (ce, te) => s(_)(ce, te), (ce, te, pe) => {
        const Ye = /* @__PURE__ */ U(() => s(_)(s(te), s(pe)));
        var Ve = ic(), it = w(Ve);
        {
          var He = (Ae) => {
            var Ke = rc(), lt = w(Ke);
            R(
              (st) => {
                Yr(lt, st), E(lt, "aria-label", `Pilih baris ${s(Ye)}`);
              },
              [() => s(f).includes(s(Ye))]
            ), J("click", lt, (st) => st.stopPropagation()), J("change", lt, () => j(s(te), e.rows.indexOf(s(te)))), b(Ae, Ke);
          };
          S(it, (Ae) => {
            r() && Ae(He);
          });
        }
        var je = y(it);
        fe(je, 17, () => s(m), (Ae) => Ae.key, (Ae, Ke) => {
          const lt = /* @__PURE__ */ U(() => s(Ke).badge?.(s(te)) ?? null);
          var st = ac(), Xn = w(st);
          {
            var Jn = (St) => {
              Zn(St, {
                get tone() {
                  return s(lt);
                },
                children: (ar, ya) => {
                  var wa = ft();
                  R(($n) => O(wa, $n), [() => z(s(te), s(Ke))]), b(ar, wa);
                },
                $$slots: { default: !0 }
              });
            }, Qn = (St) => {
              var ar = ft();
              R((ya) => O(ar, ya), [() => z(s(te), s(Ke))]), b(St, ar);
            };
            S(Xn, (St) => {
              s(lt) ? St(Jn) : St(Qn, -1);
            });
          }
          R(() => Ie(st, `text-align:${s(Ke).align ?? "left" ?? ""}`)), b(Ae, st);
        });
        var Ne = y(je);
        {
          var Qe = (Ae) => {
            var Ke = nc(), lt = w(Ke);
            ge(lt, () => e.rowActions, () => s(te)), J("click", Ke, (st) => st.stopPropagation()), b(Ae, Ke);
          };
          S(Ne, (Ae) => {
            e.rowActions && Ae(Qe);
          });
        }
        R(
          (Ae) => {
            E(Ve, "aria-selected", Ae), Ie(Ve, e.onRowClick ? "cursor:pointer" : void 0);
          },
          [
            () => r() ? s(f).includes(s(Ye)) : void 0
          ]
        ), J("click", Ve, () => e.onRowClick?.(s(te))), b(ce, Ve);
      });
      var Re = y(I, 2);
      {
        var Pe = (ce) => {
          var te = lc(), pe = w(te), Ye = w(pe), Ve = y(Ye);
          {
            var it = (Ne) => {
              var Qe = ft();
              R(() => O(Qe, `· ${s(f).length ?? ""} dipilih`)), b(Ne, Qe);
            };
            S(Ve, (Ne) => {
              s(f).length > 0 && Ne(it);
            });
          }
          var He = y(pe, 2);
          {
            var je = (Ne) => {
              So(Ne, {
                get pages() {
                  return s(k);
                },
                get page() {
                  return s(h);
                },
                set page(Qe) {
                  X(h, Qe, !0);
                }
              });
            };
            S(He, (Ne) => {
              s(k) > 1 && Ne(je);
            });
          }
          R(
            (Ne, Qe) => O(Ye, `Menampilkan ${Ne ?? ""}–${Qe ?? ""}
        dari ${s(T).length ?? ""} baris `),
            [
              () => Math.min((s(h) - 1) * i() + 1, s(T).length),
              () => Math.min(s(h) * i(), s(T).length)
            ]
          ), b(ce, te);
        };
        S(Re, (ce) => {
          o() && ce(Pe);
        });
      }
      R(() => E(W, "aria-label", e.label ?? e.caption ?? "Tabel data")), b(N, Y);
    };
    S(q, (N) => {
      l() ? N(Z) : s(T).length === 0 ? N($, 1) : N(Q, -1);
    });
  }
  b(t, G), oe();
}
me(["change", "click"]);
var cc = /* @__PURE__ */ x('<span style="color:var(--sc-color-accent)"><!></span>'), uc = /* @__PURE__ */ x('<span class="sc-stat__meta"><span><!> </span> </span>'), fc = /* @__PURE__ */ x('<div class="sc-stat"><div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem"><span class="sc-stat__label"> </span> <!></div> <span class="sc-stat__value"> </span> <!> <!></div>');
function Mu(t, e) {
  se(e, !0);
  const r = /* @__PURE__ */ U(() => typeof e.value == "number" ? os(e.value) : e.value), a = /* @__PURE__ */ U(() => (e.delta ?? 0) >= 0);
  zs(t, {
    children: (n, i) => {
      var l = fc(), c = w(l), o = w(c), u = H(o, !0), d = y(o, 2);
      {
        var v = (T) => {
          var k = cc(), p = w(k);
          le(p, {
            get name() {
              return e.icon;
            },
            size: 18
          }), b(T, k);
        };
        S(d, (T) => {
          e.icon && T(v);
        });
      }
      var h = y(c, 2), g = H(h, !0), f = y(h, 2);
      {
        var _ = (T) => {
          var k = uc(), p = w(k), F = w(p);
          {
            let B = /* @__PURE__ */ U(() => s(a) ? "trending-up" : "trending-down");
            le(F, {
              get name() {
                return s(B);
              },
              size: 14
            });
          }
          var D = y(F), z = y(p);
          R(
            (B, j) => {
              ke(p, 1, B), O(D, ` ${j ?? ""}%`), O(z, ` ${e.deltaLabel ?? "dibanding periode lalu" ?? ""}`);
            },
            [
              () => Le(qe("sc-trend", s(a) ? "sc-trend--up" : "sc-trend--down")),
              () => Math.abs(e.delta)
            ]
          ), b(T, k);
        };
        S(f, (T) => {
          e.delta !== void 0 && T(_);
        });
      }
      var m = y(f, 2);
      {
        var C = (T) => {
          var k = Ce(), p = de(k);
          ge(p, () => e.footer), b(T, k);
        };
        S(m, (T) => {
          e.footer && T(C);
        });
      }
      R(() => {
        O(u, e.label), O(g, s(r));
      }), b(n, l);
    },
    $$slots: { default: !0 }
  }), oe();
}
var dc = /* @__PURE__ */ x("<time> </time>"), vc = /* @__PURE__ */ x('<li class="sc-timeline__item"><span class="sc-timeline__dot" aria-hidden="true"></span> <div class="sc-timeline__body"><p class="sc-timeline__title"> </p> <p class="sc-timeline__meta"><!> <!> </p></div></li>'), _c = /* @__PURE__ */ x('<ol class="sc-timeline"></ol>');
function Ou(t, e) {
  let r = A(e, "label", 3, "Aktivitas");
  const a = {
    accent: "var(--sc-color-accent)",
    success: "var(--sc-color-success)",
    warning: "var(--sc-color-warning)",
    danger: "var(--sc-color-danger)"
  };
  var n = _c();
  fe(n, 21, () => e.items, At, (i, l) => {
    var c = vc(), o = w(c), u = y(o, 2), d = w(u), v = H(d, !0), h = y(d, 2), g = w(h);
    {
      var f = (T) => {
        var k = dc(), p = H(k, !0);
        R(() => O(p, s(l).time)), b(T, k);
      };
      S(g, (T) => {
        s(l).time && T(f);
      });
    }
    var _ = y(g, 2);
    {
      var m = (T) => {
        var k = ft("·");
        b(T, k);
      };
      S(_, (T) => {
        s(l).time && s(l).meta && T(m);
      });
    }
    var C = y(_);
    R(() => {
      Ie(o, `background:${a[s(l).tone ?? "accent"] ?? ""}`), O(v, s(l).title), O(C, ` ${s(l).meta ?? "" ?? ""}`);
    }), b(i, c);
  }), R(() => E(n, "aria-label", r())), b(t, n);
}
var hc = /* @__PURE__ */ nt('<line></line><text class="sc-chart__axis" text-anchor="end"> </text>', 1), gc = /* @__PURE__ */ nt('<path class="sc-chart__area"></path>'), mc = /* @__PURE__ */ nt('<circle r="3"><title> </title></circle>'), bc = /* @__PURE__ */ nt('<!><path class="sc-chart__line"></path><!>', 1), Ec = /* @__PURE__ */ nt('<text text-anchor="middle"> </text>'), yc = /* @__PURE__ */ x('<li><span class="sc-chart__swatch"></span> </li>'), wc = /* @__PURE__ */ x('<figcaption><ul class="sc-chart__legend"></ul></figcaption>'), pc = /* @__PURE__ */ x('<figure style="margin:0;display:flex;flex-direction:column;gap:.75rem"><svg class="sc-chart" role="img" preserveAspectRatio="xMidYMid meet"><title> </title><g class="sc-chart__grid"></g><!><g class="sc-chart__axis"></g></svg> <!></figure>');
function Iu(t, e) {
  se(e, !0);
  let r = A(e, "xKey", 3, "label"), a = A(e, "height", 3, 220), n = A(e, "formatValue", 3, (V) => String(V)), i = A(e, "area", 3, !0);
  const l = 640, c = { top: 16, right: 16, bottom: 28, left: 44 }, o = [
    "var(--sc-color-accent)",
    "var(--sc-color-violet)",
    "var(--sc-color-cyan)",
    "var(--sc-color-success)"
  ], u = /* @__PURE__ */ U(() => e.data.flatMap((V) => e.series.map((M) => Number(V[M.key] ?? 0)))), d = /* @__PURE__ */ U(() => Math.max(1, ...s(u))), v = /* @__PURE__ */ U(() => Math.min(0, ...s(u))), h = /* @__PURE__ */ U(() => l - c.left - c.right), g = /* @__PURE__ */ U(() => a() - c.top - c.bottom), f = (V) => c.left + (e.data.length <= 1 ? s(h) / 2 : V / (e.data.length - 1) * s(h)), _ = (V) => c.top + s(g) - (V - s(v)) / (s(d) - s(v) || 1) * s(g), m = (V, M) => V.color ?? o[M % o.length];
  function C(V) {
    return e.data.map((M, q) => `${q === 0 ? "M" : "L"}${f(q).toFixed(1)},${_(Number(M[V] ?? 0)).toFixed(1)}`).join(" ");
  }
  function T(V) {
    const M = C(V);
    return M === "" ? "" : `${M} L${f(e.data.length - 1).toFixed(1)},${_(s(v)).toFixed(1)} L${f(0).toFixed(1)},${_(s(v)).toFixed(1)} Z`;
  }
  const k = /* @__PURE__ */ U(() => [0, 0.25, 0.5, 0.75, 1].map((V) => s(v) + (s(d) - s(v)) * V)), p = /* @__PURE__ */ U(() => `${e.title ?? "Grafik garis"}: ${e.data.length} titik, ${e.series.map((V) => V.label).join(", ")}. Nilai tertinggi ${n()(s(d))}.`);
  var F = pc(), D = w(F), z = w(D), B = H(z, !0), j = y(z);
  fe(j, 20, () => s(k), (V) => V, (V, M) => {
    var q = hc(), Z = de(q), $ = y(Z), Q = H($, !0);
    R(
      (N, Y, I, W) => {
        E(Z, "x1", c.left), E(Z, "x2", l - c.right), E(Z, "y1", N), E(Z, "y2", Y), E($, "x", c.left - 8), E($, "y", I), O(Q, W);
      },
      [
        () => _(M),
        () => _(M),
        () => _(M) + 4,
        () => n()(Math.round(M))
      ]
    ), b(V, q);
  });
  var L = y(j);
  fe(L, 19, () => e.series, (V) => V.key, (V, M, q) => {
    var Z = bc(), $ = de(Z);
    {
      var Q = (I) => {
        var W = gc();
        R(
          (re, ae) => {
            E(W, "d", re), E(W, "fill", ae);
          },
          [
            () => T(s(M).key),
            () => m(s(M), s(q))
          ]
        ), b(I, W);
      };
      S($, (I) => {
        i() && e.series.length === 1 && I(Q);
      });
    }
    var N = y($), Y = y(N);
    fe(Y, 17, () => e.data, At, (I, W, re) => {
      var ae = mc(), _e = w(ae), ne = H(_e);
      R(
        (Ee, we, Ge, yt) => {
          E(ae, "cx", Ee), E(ae, "cy", we), E(ae, "fill", Ge), O(ne, `${s(W)[r()] ?? ""}: ${yt ?? ""}`);
        },
        [
          () => f(re),
          () => _(Number(s(W)[s(M).key] ?? 0)),
          () => m(s(M), s(q)),
          () => n()(Number(s(W)[s(M).key] ?? 0))
        ]
      ), b(I, ae);
    }), R(
      (I, W) => {
        E(N, "d", I), E(N, "stroke", W);
      },
      [
        () => C(s(M).key),
        () => m(s(M), s(q))
      ]
    ), b(V, Z);
  });
  var P = y(L);
  fe(P, 21, () => e.data, At, (V, M, q) => {
    var Z = Ce(), $ = de(Z);
    {
      var Q = (Y) => {
        var I = Ec(), W = H(I, !0);
        R(
          (re) => {
            E(I, "x", re), E(I, "y", a() - 8), O(W, s(M)[r()]);
          },
          [() => f(q)]
        ), b(Y, I);
      }, N = /* @__PURE__ */ U(() => e.data.length <= 8 || q % Math.ceil(e.data.length / 6) === 0);
      S($, (Y) => {
        s(N) && Y(Q);
      });
    }
    b(V, Z);
  });
  var K = y(D, 2);
  {
    var G = (V) => {
      var M = wc(), q = w(M);
      fe(q, 23, () => e.series, (Z) => Z.key, (Z, $, Q) => {
        var N = yc(), Y = w(N), I = y(Y, 1, !0);
        R(
          (W) => {
            Ie(Y, `background:${W ?? ""}`), O(I, s($).label);
          },
          [() => m(s($), s(Q))]
        ), b(Z, N);
      }), b(V, M);
    };
    S(K, (V) => {
      e.series.length > 1 && V(G);
    });
  }
  R(() => {
    E(D, "viewBox", `0 0 640 ${a() ?? ""}`), E(D, "aria-label", s(p)), O(B, e.title ?? "Grafik garis");
  }), b(t, F), oe();
}
var xc = /* @__PURE__ */ nt('<line></line><text class="sc-chart__axis" text-anchor="end"> </text>', 1), Tc = /* @__PURE__ */ nt('<rect class="sc-chart__bar" rx="3"><title> </title></rect>'), kc = /* @__PURE__ */ nt('<!><text class="sc-chart__axis" text-anchor="middle"> </text>', 1), Rc = /* @__PURE__ */ x('<li><span class="sc-chart__swatch"></span> </li>'), Cc = /* @__PURE__ */ x('<figcaption><ul class="sc-chart__legend"></ul></figcaption>'), Ac = /* @__PURE__ */ x('<figure style="margin:0;display:flex;flex-direction:column;gap:.75rem"><svg class="sc-chart" role="img" preserveAspectRatio="xMidYMid meet"><title> </title><g class="sc-chart__grid"></g><!></svg> <!></figure>');
function Lu(t, e) {
  se(e, !0);
  let r = A(e, "xKey", 3, "label"), a = A(e, "height", 3, 220), n = A(e, "formatValue", 3, (L) => String(L));
  const i = 640, l = { top: 16, right: 16, bottom: 28, left: 44 }, c = [
    "var(--sc-color-accent)",
    "var(--sc-color-violet)",
    "var(--sc-color-cyan)"
  ], o = /* @__PURE__ */ U(() => e.data.flatMap((L) => e.series.map((P) => Number(L[P.key] ?? 0)))), u = /* @__PURE__ */ U(() => Math.max(1, ...s(o))), d = /* @__PURE__ */ U(() => i - l.left - l.right), v = /* @__PURE__ */ U(() => a() - l.top - l.bottom), h = /* @__PURE__ */ U(() => e.data.length === 0 ? s(d) : s(d) / e.data.length), g = /* @__PURE__ */ U(() => Math.min(28, s(h) * 0.66 / Math.max(1, e.series.length))), f = (L) => l.top + s(v) - L / s(u) * s(v), _ = (L, P) => L.color ?? c[P % c.length], m = /* @__PURE__ */ U(() => [0, 0.25, 0.5, 0.75, 1].map((L) => s(u) * L)), C = /* @__PURE__ */ U(() => `${e.title ?? "Grafik batang"}: ${e.data.length} kategori, ${e.series.map((L) => L.label).join(", ")}. Nilai tertinggi ${n()(s(u))}.`);
  var T = Ac(), k = w(T), p = w(k), F = H(p, !0), D = y(p);
  fe(D, 20, () => s(m), (L) => L, (L, P) => {
    var K = xc(), G = de(K), V = y(G), M = H(V, !0);
    R(
      (q, Z, $, Q) => {
        E(G, "x1", l.left), E(G, "x2", i - l.right), E(G, "y1", q), E(G, "y2", Z), E(V, "x", l.left - 8), E(V, "y", $), O(M, Q);
      },
      [
        () => f(P),
        () => f(P),
        () => f(P) + 4,
        () => n()(Math.round(P))
      ]
    ), b(L, K);
  });
  var z = y(D);
  fe(z, 17, () => e.data, At, (L, P, K) => {
    const G = /* @__PURE__ */ U(() => l.left + K * s(h) + (s(h) - s(g) * e.series.length) / 2);
    var V = kc(), M = de(V);
    fe(M, 19, () => e.series, ($) => $.key, ($, Q, N) => {
      var Y = Tc(), I = w(Y), W = H(I);
      R(
        (re, ae, _e, ne, Ee) => {
          E(Y, "x", s(G) + s(N) * s(g)), E(Y, "y", re), E(Y, "width", ae), E(Y, "height", _e), E(Y, "fill", ne), O(W, `${s(P)[r()] ?? ""} — ${s(Q).label ?? ""}: ${Ee ?? ""}`);
        },
        [
          () => f(Number(s(P)[s(Q).key] ?? 0)),
          () => Math.max(2, s(g) - 2),
          () => Math.max(0, l.top + s(v) - f(Number(s(P)[s(Q).key] ?? 0))),
          () => _(s(Q), s(N)),
          () => n()(Number(s(P)[s(Q).key] ?? 0))
        ]
      ), b($, Y);
    });
    var q = y(M), Z = H(q, !0);
    R(() => {
      E(q, "x", l.left + K * s(h) + s(h) / 2), E(q, "y", a() - 8), O(Z, s(P)[r()]);
    }), b(L, V);
  });
  var B = y(k, 2);
  {
    var j = (L) => {
      var P = Cc(), K = w(P);
      fe(K, 23, () => e.series, (G) => G.key, (G, V, M) => {
        var q = Rc(), Z = w(q), $ = y(Z, 1, !0);
        R(
          (Q) => {
            Ie(Z, `background:${Q ?? ""}`), O($, s(V).label);
          },
          [() => _(s(V), s(M))]
        ), b(G, q);
      }), b(L, P);
    };
    S(B, (L) => {
      e.series.length > 1 && L(j);
    });
  }
  R(() => {
    E(k, "viewBox", `0 0 640 ${a() ?? ""}`), E(k, "aria-label", s(C)), O(F, e.title ?? "Grafik batang");
  }), b(t, T), oe();
}
var Sc = /* @__PURE__ */ nt('<circle fill="none" stroke-linecap="butt"><title> </title></circle>'), Dc = /* @__PURE__ */ x('<li><span class="sc-chart__swatch"></span> </li>'), Nc = /* @__PURE__ */ x('<figure style="margin:0;display:flex;flex-wrap:wrap;align-items:center;gap:1.25rem"><svg role="img"><title> </title><g><circle fill="none" stroke="var(--sc-color-surface-3)"></circle><!></g><text x="50%" y="47%" text-anchor="middle" fill="var(--sc-color-text)" font-size="20" font-weight="600" font-family="var(--sc-font-sans)"> </text><text x="50%" y="58%" text-anchor="middle" fill="var(--sc-color-text-muted)" font-size="11" font-family="var(--sc-font-sans)">Total</text></svg> <figcaption><ul class="sc-chart__legend" style="flex-direction:column;align-items:flex-start"></ul></figcaption></figure>');
function Pu(t, e) {
  se(e, !0);
  let r = A(e, "size", 3, 180), a = A(e, "thickness", 3, 18), n = A(e, "formatValue", 3, (D) => String(D));
  const i = [
    "var(--sc-color-accent)",
    "var(--sc-color-violet)",
    "var(--sc-color-cyan)",
    "var(--sc-color-success)",
    "var(--sc-color-warning)"
  ], l = /* @__PURE__ */ U(() => e.data.reduce((D, z) => D + Math.max(0, z.value), 0)), c = /* @__PURE__ */ U(() => (r() - a()) / 2), o = /* @__PURE__ */ U(() => 2 * Math.PI * s(c)), u = /* @__PURE__ */ U(() => {
    let D = 0;
    return e.data.map((z, B) => {
      const j = s(l) === 0 ? 0 : Math.max(0, z.value) / s(l), L = {
        ...z,
        color: z.color ?? i[B % i.length],
        dash: j * s(o),
        offset: D
      };
      return D += j * s(o), L;
    });
  }), d = /* @__PURE__ */ U(() => `${e.title ?? "Diagram donat"}: total ${n()(s(l))}. ${e.data.map((D) => `${D.label} ${n()(D.value)}`).join(", ")}.`);
  var v = Nc(), h = w(v), g = w(h), f = H(g, !0), _ = y(g), m = w(_), C = y(m);
  fe(C, 17, () => s(u), (D) => D.label, (D, z) => {
    var B = Sc(), j = w(B), L = H(j);
    R(
      (P) => {
        E(B, "cx", r() / 2), E(B, "cy", r() / 2), E(B, "r", s(c)), E(B, "stroke", s(z).color), E(B, "stroke-width", a()), E(B, "stroke-dasharray", `${s(z).dash ?? ""} ${s(o) - s(z).dash}`), E(B, "stroke-dashoffset", -s(z).offset), O(L, `${s(z).label ?? ""}: ${P ?? ""}`);
      },
      [() => n()(s(z).value)]
    ), b(D, B);
  });
  var T = y(_), k = H(T, !0), p = y(h, 2), F = w(p);
  fe(F, 21, () => s(u), (D) => D.label, (D, z) => {
    var B = Dc(), j = w(B), L = y(j);
    R(
      (P, K) => {
        Ie(j, `background:${s(z).color ?? ""}`), O(L, ` ${s(z).label ?? ""} · ${P ?? ""} (${K ?? ""}%)`);
      },
      [
        () => n()(s(z).value),
        () => s(l) === 0 ? 0 : Math.round(s(z).value / s(l) * 100)
      ]
    ), b(D, B);
  }), R(
    (D) => {
      E(h, "width", r()), E(h, "height", r()), E(h, "viewBox", `0 0 ${r() ?? ""} ${r() ?? ""}`), E(h, "aria-label", s(d)), O(f, e.title ?? "Diagram donat"), E(_, "transform", `rotate(-90 ${r() / 2} ${r() / 2})`), E(m, "cx", r() / 2), E(m, "cy", r() / 2), E(m, "r", s(c)), E(m, "stroke-width", a()), O(k, D);
    },
    [() => n()(s(l))]
  ), b(t, v), oe();
}
const za = "smilecore.theme", Ur = "smilecore.accent";
function Fc() {
  return typeof window > "u" || typeof window.matchMedia != "function" ? "light" : window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
}
class Mc {
  #t = /* @__PURE__ */ ue("system");
  get mode() {
    return s(this.#t);
  }
  set mode(e) {
    X(this.#t, e, !0);
  }
  #r = /* @__PURE__ */ ue("light");
  get resolved() {
    return s(this.#r);
  }
  set resolved(e) {
    X(this.#r, e, !0);
  }
  #e = /* @__PURE__ */ ue(null);
  get accent() {
    return s(this.#e);
  }
  set accent(e) {
    X(this.#e, e, !0);
  }
  #i = null;
  #a = null;
  #n = !1;
  start(e) {
    if (!(typeof document > "u")) {
      this.#i = e ?? document.documentElement;
      try {
        const r = window.localStorage.getItem(za);
        (r === "light" || r === "dark" || r === "system") && (this.mode = r), this.accent = window.localStorage.getItem(Ur);
      } catch {
      }
      this.#a = window.matchMedia("(prefers-color-scheme: dark)"), this.#a.addEventListener("change", this.#l), this.#n = !0, this.apply();
    }
  }
  #l = () => {
    this.mode === "system" && this.apply();
  };
  setMode(e) {
    this.mode = e;
    try {
      window.localStorage.setItem(za, e);
    } catch {
    }
    this.apply();
  }
  /** light → dark → system → light */
  cycle() {
    const e = ["light", "dark", "system"];
    this.setMode(e[(e.indexOf(this.mode) + 1) % e.length]);
  }
  toggle() {
    this.setMode(this.resolved === "dark" ? "light" : "dark");
  }
  setAccent(e) {
    this.accent = e;
    try {
      e === null ? window.localStorage.removeItem(Ur) : window.localStorage.setItem(Ur, e);
    } catch {
    }
    this.apply();
  }
  apply() {
    this.resolved = this.mode === "system" ? Fc() : this.mode;
    const e = this.#i;
    e !== null && (e.dataset.theme = this.resolved, e.style.colorScheme = this.resolved, this.accent === null ? (e.style.removeProperty("--sc-color-accent"), e.style.removeProperty("--sc-color-accent-hover"), e.style.removeProperty("--sc-color-accent-soft")) : (e.style.setProperty("--sc-color-accent", this.accent), e.style.setProperty("--sc-color-accent-hover", this.accent), e.style.setProperty("--sc-color-accent-soft", `color-mix(in srgb, ${this.accent} 18%, transparent)`)));
  }
  stop() {
    this.#a?.removeEventListener("change", this.#l), this.#a = null, this.#n = !1;
  }
  get started() {
    return this.#n;
  }
}
const ct = new Mc();
var Oc = /* @__PURE__ */ x('<span class="sc-visually-hidden"> </span>'), Ic = /* @__PURE__ */ x('<button type="button" class="sc-topbar__icon-btn"><!> <!></button>');
function Lc(t, e) {
  se(e, !0);
  let r = A(e, "compact", 3, !1);
  Ct(() => {
    ct.started || ct.start();
  });
  const a = {
    light: "Mode terang",
    dark: "Mode gelap",
    system: "Ikuti sistem"
  }, n = { light: "sun", dark: "moon", system: "monitor" }, i = /* @__PURE__ */ U(() => ct.mode === "light" ? "Mode gelap" : ct.mode === "dark" ? "Ikuti sistem" : "Mode terang");
  var l = Ic(), c = w(l);
  le(c, {
    get name() {
      return n[ct.mode];
    },
    size: 18
  });
  var o = y(c, 2);
  {
    var u = (d) => {
      var v = Oc(), h = H(v, !0);
      R(() => O(h, a[ct.mode])), b(d, v);
    };
    S(o, (d) => {
      r() || d(u);
    });
  }
  R(
    (d) => {
      E(l, "aria-label", `Tema: ${a[ct.mode]}. Ganti ke ${s(i)}`), E(l, "title", d);
    },
    [
      () => `${a[ct.mode]} — klik untuk ${s(i).toLowerCase()}`
    ]
  ), J("click", l, () => ct.cycle()), b(t, l), oe();
}
me(["click"]);
var Pc = /* @__PURE__ */ x('<button type="button" class="sc-topbar__icon-btn sc-topbar__menu" aria-label="Buka menu navigasi"><!></button>'), Yc = /* @__PURE__ */ x('<span class="sc-topbar__title"> </span>'), Vc = /* @__PURE__ */ x('<button type="button" class="sc-topbar__search" aria-keyshortcuts="Meta+K Control+K"><!> <span> </span> <span class="sc-kbd"> </span></button>'), Bc = /* @__PURE__ */ x('<header class="sc-topbar"><div class="sc-topbar__left"><!> <!> <!></div> <div class="sc-topbar__right"><!> <!> <!> <!></div></header>');
function zc(t, e) {
  se(e, !0);
  let r = A(e, "searchPlaceholder", 3, "Cari…"), a = A(e, "showThemeToggle", 3, !0);
  const n = /* @__PURE__ */ U(() => typeof navigator < "u" && /Mac|iPhone|iPad/.test(navigator.platform) ? "⌘K" : "Ctrl K");
  var i = Bc(), l = w(i), c = w(l);
  {
    var o = (k) => {
      var p = Pc(), F = w(p);
      le(F, { name: "menu", size: 18 }), R(() => E(p, "aria-expanded", e.menuExpanded)), J("click", p, function(...D) {
        e.onMenuToggle?.apply(this, D);
      }), b(k, p);
    };
    S(c, (k) => {
      e.onMenuToggle && k(o);
    });
  }
  var u = y(c, 2);
  {
    var d = (k) => {
      var p = Yc(), F = H(p, !0);
      R(() => O(F, e.title)), b(k, p);
    };
    S(u, (k) => {
      e.title && k(d);
    });
  }
  var v = y(u, 2);
  {
    var h = (k) => {
      var p = Vc(), F = w(p);
      le(F, { name: "search", size: 14 });
      var D = y(F, 2), z = H(D, !0), B = y(D, 2), j = H(B, !0);
      R(() => {
        O(z, r()), O(j, s(n));
      }), J("click", p, function(...L) {
        e.onSearch?.apply(this, L);
      }), b(k, p);
    };
    S(v, (k) => {
      e.onSearch && k(h);
    });
  }
  var g = y(l, 2), f = w(g);
  ge(f, () => e.actions ?? De);
  var _ = y(f, 2);
  ge(_, () => e.notifications ?? De);
  var m = y(_, 2);
  {
    var C = (k) => {
      Lc(k, {});
    };
    S(m, (k) => {
      a() && k(C);
    });
  }
  var T = y(m, 2);
  ge(T, () => e.children ?? De), b(t, i), oe();
}
me(["click"]);
var Hc = /* @__PURE__ */ x('<span class="sc-topbar__dot" aria-hidden="true"></span>'), Uc = /* @__PURE__ */ x('<p class="sc-command__empty"> </p>'), qc = /* @__PURE__ */ x('<li><button type="button"><!> <span class="sc-notification__title" style="flex:1"> <span class="sc-notification__meta" style="display:block"> <!> </span></span></button></li>'), Gc = /* @__PURE__ */ x('<ul class="sc-notifications__list"></ul>'), jc = /* @__PURE__ */ x('<div class="sc-notifications" role="dialog" style="position:absolute;right:0;top:calc(100% + .5rem);z-index:var(--sc-z-dialog)"><div class="sc-notifications__header"><span> </span> <div style="display:flex;align-items:center;gap:.5rem"><!> <button type="button" class="sc-btn sc-btn--ghost sc-btn--sm">Tandai dibaca</button></div></div> <!></div>'), Kc = /* @__PURE__ */ x('<div class="sc-notifications-wrap"><button type="button" class="sc-topbar__icon-btn" aria-haspopup="dialog"><!> <!></button> <!></div>');
function Wc(t, e) {
  se(e, !0);
  let r = A(e, "emptyTitle", 3, "Tidak ada notifikasi"), a = A(e, "label", 3, "Notifikasi"), n = /* @__PURE__ */ ue(!1), i = /* @__PURE__ */ ue(null);
  function l() {
    X(n, !s(n)), s(n) && e.onopen?.();
  }
  function c(m) {
    s(n) && s(i) !== null && !s(i).contains(m.target) && X(n, !1);
  }
  function o(m) {
    m.key === "Escape" && s(n) && X(n, !1);
  }
  var u = Kc();
  Je("click", rt, c), Je("keydown", rt, o);
  var d = w(u), v = w(d);
  le(v, { name: "bell", size: 18 });
  var h = y(v, 2);
  {
    var g = (m) => {
      var C = Hc();
      b(m, C);
    };
    S(h, (m) => {
      ot.unread > 0 && m(g);
    });
  }
  var f = y(d, 2);
  {
    var _ = (m) => {
      var C = jc(), T = w(C), k = w(T), p = H(k, !0), F = y(k, 2), D = w(F);
      {
        var z = (K) => {
          Zn(K, {
            tone: "accent",
            children: (G, V) => {
              var M = ft();
              R(() => O(M, `${ot.unread ?? ""} baru`)), b(G, M);
            },
            $$slots: { default: !0 }
          });
        };
        S(D, (K) => {
          ot.unread > 0 && K(z);
        });
      }
      var B = y(D, 2), j = y(T, 2);
      {
        var L = (K) => {
          var G = Uc(), V = H(G, !0);
          R(() => O(V, r())), b(K, G);
        }, P = (K) => {
          var G = Gc();
          fe(G, 21, () => ot.items, (V) => V.id, (V, M) => {
            var q = qc(), Z = w(q);
            let $;
            var Q = w(Z);
            {
              let ne = /* @__PURE__ */ U(() => s(M).tone === "danger" ? "alert-circle" : s(M).tone === "success" ? "check-circle" : "info");
              le(Q, {
                get name() {
                  return s(ne);
                },
                size: 18
              });
            }
            var N = y(Q, 2), Y = w(N), I = y(Y), W = w(I), re = y(W);
            {
              var ae = (ne) => {
                var Ee = ft("·");
                b(ne, Ee);
              };
              S(re, (ne) => {
                s(M).body && ne(ae);
              });
            }
            var _e = y(re, 1, !0);
            R(
              (ne) => {
                $ = ke(Z, 1, "sc-notification", null, $, { "sc-notification--unread": s(M).read !== !0 }), O(Y, `${s(M).title ?? ""} `), O(W, `${s(M).body ?? "" ?? ""} `), O(_e, ne);
              },
              [() => cs(s(M).time)]
            ), J("click", Z, () => {
              ot.markRead(s(M).id), s(M).href && (window.location.href = s(M).href);
            }), b(V, q);
          }), b(K, G);
        };
        S(j, (K) => {
          ot.items.length === 0 ? K(L) : K(P, -1);
        });
      }
      R(() => {
        E(C, "aria-label", a()), O(p, a());
      }), J("click", B, () => ot.markAllRead()), b(m, C);
    };
    S(f, (m) => {
      s(n) && m(_);
    });
  }
  Dr(u, (m) => X(i, m), () => s(i)), R(() => {
    E(d, "aria-label", ot.unread > 0 ? `${a()}, ${ot.unread} belum dibaca` : a()), E(d, "aria-expanded", s(n));
  }), J("click", d, l), b(t, u), oe();
}
me(["click"]);
function ra(t, e) {
  return t.active !== void 0 ? t.active : t.children && t.children.length > 0 ? t.children.some((r) => ra(r, e)) : t.href === void 0 ? !1 : t.href === "/" || t.href === "" ? e === t.href : e === t.href || e.startsWith(`${t.href}/`);
}
function aa(t, e) {
  return t.filter((r) => !r.hidden && (r.permission === void 0 || e === void 0 || e(r.permission))).map((r) => ({ ...r, children: r.children ? aa(r.children, e) : void 0 }));
}
var Zc = /* @__PURE__ */ x('<button type="button" class="sc-sidebar__close" aria-label="Tutup menu navigasi"><!></button>'), Xc = /* @__PURE__ */ x('<span class="sc-nav-group__label"> </span>'), Jc = /* @__PURE__ */ x('<span class="sc-nav-link__icon"><!></span>'), Qc = /* @__PURE__ */ x('<span class="sc-nav-link__badge sc-badge sc-badge--accent"> </span>'), $c = /* @__PURE__ */ x('<a><span class="sc-nav-link__label"> </span></a>'), eu = /* @__PURE__ */ x('<div class="sc-nav-sub"></div>'), tu = /* @__PURE__ */ x('<a><!> <span class="sc-nav-link__label"> </span> <!></a> <!>', 1), ru = /* @__PURE__ */ x('<div class="sc-nav-group"><!> <!></div>'), au = /* @__PURE__ */ x('<div class="sc-sidebar__footer"><!></div>'), nu = /* @__PURE__ */ x('<div class="sc-sidebar"><a class="sc-sidebar__brand"><span class="sc-sidebar__logo" aria-hidden="true"> </span> <span> </span></a> <!> <nav class="sc-sidebar__nav"></nav> <!></div>');
function Ha(t, e) {
  se(e, !0);
  let r = A(e, "brand", 19, () => ({ name: "SmileCore", href: "/", initials: "SC" })), a = A(e, "activePath", 3, ""), n = A(e, "collapsed", 3, !1), i = A(e, "label", 3, "Navigasi utama"), l = A(e, "id", 3, "sc-sidebar");
  const c = /* @__PURE__ */ U(() => e.groups.map((k) => ({ ...k, items: aa(k.items, e.can) })).filter((k) => k.items.length > 0));
  var o = nu(), u = w(o), d = w(u), v = H(d, !0), h = y(d, 2), g = H(h, !0), f = y(u, 2);
  {
    var _ = (k) => {
      var p = Zc(), F = w(p);
      le(F, { name: "x", size: 16 }), J("click", p, function(...D) {
        e.onClose?.apply(this, D);
      }), b(k, p);
    };
    S(f, (k) => {
      e.onClose && k(_);
    });
  }
  var m = y(f, 2);
  fe(m, 23, () => s(c), (k, p) => k.label ?? p, (k, p) => {
    var F = ru(), D = w(F);
    {
      var z = (j) => {
        var L = Xc(), P = H(L, !0);
        R(() => O(P, s(p).label)), b(j, L);
      };
      S(D, (j) => {
        s(p).label && j(z);
      });
    }
    var B = y(D, 2);
    fe(B, 17, () => s(p).items, (j) => j.label, (j, L) => {
      const P = /* @__PURE__ */ U(() => ra(s(L), a()));
      var K = tu(), G = de(K), V = w(G);
      {
        var M = (I) => {
          var W = Jc(), re = w(W);
          le(re, {
            get name() {
              return s(L).icon;
            },
            size: 18
          }), b(I, W);
        };
        S(V, (I) => {
          s(L).icon && I(M);
        });
      }
      var q = y(V, 2), Z = H(q, !0), $ = y(q, 2);
      {
        var Q = (I) => {
          var W = Qc(), re = H(W, !0);
          R(() => O(re, s(L).badge)), b(I, W);
        };
        S($, (I) => {
          s(L).badge !== void 0 && I(Q);
        });
      }
      var N = y(G, 2);
      {
        var Y = (I) => {
          var W = eu();
          fe(W, 21, () => aa(s(L).children, e.can), (re) => re.label, (re, ae) => {
            const _e = /* @__PURE__ */ U(() => ra(s(ae), a()));
            var ne = $c(), Ee = w(ne), we = H(Ee, !0);
            R(
              (Ge) => {
                ke(ne, 1, Ge), E(ne, "href", s(ae).href ?? "#"), E(ne, "aria-current", s(_e) ? "page" : void 0), O(we, s(ae).label);
              },
              [
                () => Le(qe("sc-nav-link", s(_e) && "sc-nav-link--active"))
              ]
            ), J("click", ne, () => e.onNavigate?.(s(ae))), b(re, ne);
          }), b(I, W);
        };
        S(N, (I) => {
          s(L).children && s(L).children.length > 0 && !n() && I(Y);
        });
      }
      R(
        (I) => {
          ke(G, 1, I), E(G, "href", s(L).href ?? "#"), E(G, "aria-current", s(P) ? "page" : void 0), E(G, "title", n() ? s(L).label : void 0), O(Z, s(L).label);
        },
        [
          () => Le(qe("sc-nav-link", s(P) && "sc-nav-link--active"))
        ]
      ), J("click", G, () => e.onNavigate?.(s(L))), b(j, K);
    }), b(k, F);
  });
  var C = y(m, 2);
  {
    var T = (k) => {
      var p = au(), F = w(p);
      ge(F, () => e.footer), b(k, p);
    };
    S(C, (k) => {
      e.footer && k(T);
    });
  }
  R(
    (k) => {
      E(o, "id", l()), E(u, "href", r().href ?? "/"), E(u, "title", n() ? r().name : void 0), O(v, k), O(g, r().name), E(m, "aria-label", i());
    },
    [() => r().initials ?? r().name.slice(0, 1)]
  ), b(t, o), oe();
}
me(["click"]);
var iu = /* @__PURE__ */ x('<span style="display:inline-flex;align-items:center;gap:.5rem"><!> <span style="display:none" class="sc-user-menu__name"> </span></span>');
function lu(t, e) {
  se(e, !0);
  let r = A(e, "profileHref", 3, "/profile"), a = A(e, "logoutHref", 3, "/logout");
  const n = /* @__PURE__ */ U(() => e.items ?? [
    { heading: e.user.email ?? e.user.name },
    { label: "Profil saya", icon: "users", href: r() },
    { label: "Pengaturan", icon: "settings", href: "/settings" },
    "separator",
    {
      label: "Keluar",
      icon: "log-out",
      danger: !0,
      onSelect: e.onLogout,
      href: e.onLogout ? void 0 : a()
    }
  ]);
  {
    const i = (c) => {
      var o = iu(), u = w(o);
      Ms(u, {
        get name() {
          return e.user.name;
        },
        get src() {
          return e.user.avatar;
        },
        size: "sm"
      });
      var d = y(u, 2), v = H(d, !0);
      R(() => O(v, e.user.name)), b(c, o);
    };
    let l = /* @__PURE__ */ U(() => `Menu pengguna: ${e.user.name}`);
    Po(t, {
      get label() {
        return s(l);
      },
      get items() {
        return s(n);
      },
      trigger: i,
      $$slots: { trigger: !0 }
    });
  }
  oe();
}
var su = /* @__PURE__ */ x('<div style="display:flex;align-items:center;gap:.25rem"><!> <!> <button type="button" class="sc-topbar__icon-btn sc-shell__collapser"><!></button></div>'), ou = /* @__PURE__ */ x('<h1 class="sc-page__title"> </h1>'), cu = /* @__PURE__ */ x('<p class="sc-page__subtitle"> </p>'), uu = /* @__PURE__ */ x('<div class="sc-page__header"><div class="sc-page__heading"><!> <!></div> <div class="sc-page__actions"><!> <!></div></div>'), fu = /* @__PURE__ */ x('<footer class="sc-footer"><!></footer>'), du = /* @__PURE__ */ x('<button type="button" class="sc-shell__backdrop sc-shell__backdrop--open" aria-label="Tutup menu"></button> <div class="sc-shell__drawer"><!></div>', 1), vu = /* @__PURE__ */ x('<div class="sc-app"><div><!> <div class="sc-shell__content"><!> <main class="sc-page" id="sc-main"><!> <!> <!></main> <!></div></div> <!> <!> <!></div>');
function Yu(t, e) {
  se(e, !0);
  const r = (M) => {
    var q = su(), Z = w(q);
    Wc(Z, {});
    var $ = y(Z, 2);
    {
      var Q = (I) => {
        lu(I, {
          get user() {
            return e.user;
          }
        });
      };
      S($, (I) => {
        e.user && I(Q);
      });
    }
    var N = y($, 2), Y = w(N);
    {
      let I = /* @__PURE__ */ U(() => o() ? "chevron-right" : "chevron-left");
      le(Y, {
        get name() {
          return s(I);
        },
        size: 16
      });
    }
    R(() => {
      E(N, "aria-label", o() ? "Perluas sidebar" : "Ciutkan sidebar"), E(N, "aria-pressed", o());
    }), J("click", N, () => o(!o())), b(M, q);
  };
  let a = A(e, "brand", 19, () => ({ name: "SmileCore", href: "/", initials: "SC" })), n = A(e, "activePath", 3, ""), i = A(e, "breadcrumbs", 19, () => []), l = A(e, "commands", 19, () => []), c = A(e, "searchPlaceholder", 3, "Cari…"), o = A(e, "sidebarCollapsed", 15, !1), u = /* @__PURE__ */ ue(!1), d = /* @__PURE__ */ ue(!1);
  function v(M) {
    if (M.key === "Escape" && s(u)) {
      X(u, !1);
      return;
    }
    (M.metaKey || M.ctrlKey) && M.key.toLowerCase() === "k" && (M.preventDefault(), X(d, !s(d)));
  }
  Ct(() => {
    if (!s(u)) return;
    const M = document.body.style.overflow;
    return document.body.style.overflow = "hidden", () => {
      document.body.style.overflow = M;
    };
  });
  var h = vu();
  Je("keydown", rt, v);
  var g = w(h);
  let f;
  var _ = w(g);
  Ha(_, {
    get groups() {
      return e.nav;
    },
    get brand() {
      return a();
    },
    get activePath() {
      return n();
    },
    get can() {
      return e.can;
    },
    get collapsed() {
      return o();
    },
    onNavigate: () => X(u, !1)
  });
  var m = y(_, 2), C = w(m);
  {
    let M = /* @__PURE__ */ U(() => l().length > 0 ? () => X(d, !0) : void 0);
    zc(C, {
      get title() {
        return e.title;
      },
      get searchPlaceholder() {
        return c();
      },
      get menuExpanded() {
        return s(u);
      },
      onMenuToggle: () => X(u, !0),
      get onSearch() {
        return s(M);
      },
      get notifications() {
        return r;
      }
    });
  }
  var T = y(C, 2), k = w(T);
  {
    var p = (M) => {
      ko(M, {
        get items() {
          return i();
        }
      });
    };
    S(k, (M) => {
      i().length > 0 && M(p);
    });
  }
  var F = y(k, 2);
  {
    var D = (M) => {
      var q = uu(), Z = w(q), $ = w(Z);
      {
        var Q = (_e) => {
          var ne = ou(), Ee = H(ne, !0);
          R(() => O(Ee, e.pageTitle)), b(_e, ne);
        };
        S($, (_e) => {
          e.pageTitle && _e(Q);
        });
      }
      var N = y($, 2);
      {
        var Y = (_e) => {
          var ne = cu(), Ee = H(ne, !0);
          R(() => O(Ee, e.pageSubtitle)), b(_e, ne);
        };
        S(N, (_e) => {
          e.pageSubtitle && _e(Y);
        });
      }
      var I = y(Z, 2), W = w(I);
      {
        var re = (_e) => {
          var ne = Ce(), Ee = de(ne);
          ge(Ee, () => e.toolbar), b(_e, ne);
        };
        S(W, (_e) => {
          e.toolbar && _e(re);
        });
      }
      var ae = y(W, 2);
      ge(ae, () => e.pageActions ?? De), b(M, q);
    };
    S(F, (M) => {
      (e.pageTitle || e.pageSubtitle || e.pageActions || e.toolbar) && M(D);
    });
  }
  var z = y(F, 2);
  ge(z, () => e.children ?? De);
  var B = y(T, 2);
  {
    var j = (M) => {
      var q = fu(), Z = w(q);
      {
        var $ = (N) => {
          var Y = Ce(), I = de(Y);
          ge(I, () => e.footer), b(N, Y);
        }, Q = (N) => {
          var Y = ft();
          R(() => O(Y, e.footerText)), b(N, Y);
        };
        S(Z, (N) => {
          e.footer ? N($) : N(Q, -1);
        });
      }
      b(M, q);
    };
    S(B, (M) => {
      (e.footerText || e.footer) && M(j);
    });
  }
  var L = y(g, 2);
  {
    var P = (M) => {
      var q = du(), Z = de(q), $ = y(Z, 2), Q = w($);
      Ha(Q, {
        get groups() {
          return e.nav;
        },
        get brand() {
          return a();
        },
        get activePath() {
          return n();
        },
        get can() {
          return e.can;
        },
        id: "sc-sidebar-mobile",
        onNavigate: () => X(u, !1),
        onClose: () => X(u, !1)
      }), J("click", Z, () => X(u, !1)), b(M, q);
    };
    S(L, (M) => {
      s(u) && M(P);
    });
  }
  var K = y(L, 2);
  {
    var G = (M) => {
      qo(M, {
        get items() {
          return l();
        },
        get open() {
          return s(d);
        },
        set open(q) {
          X(d, q, !0);
        }
      });
    };
    S(K, (M) => {
      l().length > 0 && M(G);
    });
  }
  var V = y(K, 2);
  ro(V, {}), R(() => f = ke(g, 1, "sc-shell", null, f, { "sc-shell--collapsed": o() })), b(t, h), oe();
}
me(["click"]);
class dr extends Error {
  status;
  code;
  details;
  requestId;
  constructor(e, r, a, n = {}, i) {
    super(a), this.name = "ApiClientError", this.status = e, this.code = r, this.details = n, this.requestId = i;
  }
}
function Vu(t = {}) {
  const e = (t.baseUrl ?? "/api/v1").replace(/\/+$/, ""), r = t.fetch ?? globalThis.fetch.bind(globalThis), a = t.headers ?? {}, n = t.token, i = t.credentials ?? (n === void 0 ? "same-origin" : "omit"), l = t.timeoutMs ?? 15e3;
  function c(u, d) {
    const v = u.startsWith("http://") || u.startsWith("https://") ? u : `${e}${u.startsWith("/") ? u : `/${u}`}`;
    if (!d)
      return v;
    const h = new URLSearchParams();
    for (const [f, _] of Object.entries(d))
      _ == null || _ === "" || h.set(f, Array.isArray(_) ? _.join(",") : String(_));
    const g = h.toString();
    return g === "" ? v : `${v}${v.includes("?") ? "&" : "?"}${g}`;
  }
  async function o(u, d = {}) {
    const v = d.method ?? "GET", h = new Headers({ Accept: "application/json", "X-Requested-With": "XMLHttpRequest" });
    for (const [T, k] of Object.entries({ ...a, ...d.headers ?? {} }))
      h.set(T, k);
    const g = typeof n == "function" ? n() : n;
    if (g)
      h.set("Authorization", `Bearer ${g}`);
    else if (v !== "GET") {
      const T = t.csrf?.();
      T && h.set("X-CSRF-TOKEN", T);
    }
    const f = {
      method: v,
      headers: h,
      credentials: d.credentials ?? i
    };
    d.body !== void 0 && (h.set("Content-Type", "application/json"), f.body = JSON.stringify(d.body));
    const _ = new AbortController(), m = setTimeout(() => _.abort(), l), C = d.signal;
    C && (C.aborted ? _.abort() : C.addEventListener("abort", () => _.abort(), { once: !0 })), f.signal = _.signal;
    try {
      const T = await r(c(u, d.query), f);
      if (T.status === 204)
        return;
      const k = await T.text();
      let p = null;
      if (k !== "")
        try {
          p = JSON.parse(k);
        } catch {
          p = null;
        }
      if (!T.ok)
        throw _u(T.status, p);
      return p;
    } catch (T) {
      throw T instanceof dr ? T : T instanceof DOMException && T.name === "AbortError" ? new dr(0, "aborted", "Permintaan dibatalkan atau melebihi batas waktu.") : new dr(0, "network_error", T instanceof Error ? T.message : "Permintaan gagal.");
    } finally {
      clearTimeout(m);
    }
  }
  return {
    request: o,
    url: c,
    get: (u, d) => o(u, { ...d, method: "GET" }),
    post: (u, d, v) => o(u, { ...v, method: "POST", body: d }),
    put: (u, d, v) => o(u, { ...v, method: "PUT", body: d }),
    patch: (u, d, v) => o(u, { ...v, method: "PATCH", body: d }),
    delete: (u, d) => o(u, { ...d, method: "DELETE" })
  };
}
function _u(t, e) {
  const a = e?.error, n = typeof a?.message == "string" && a.message !== "" ? a.message : `Permintaan gagal (HTTP ${t}).`;
  return new dr(
    t,
    typeof a?.code == "string" ? a.code : "http_error",
    n,
    a?.details ?? {},
    a?.request_id
  );
}
export {
  Cu as Alert,
  dr as ApiClientError,
  Yu as AppShell,
  Ms as Avatar,
  Zn as Badge,
  Lu as BarChart,
  ko as Breadcrumb,
  yr as Button,
  zs as Card,
  yu as Checkbox,
  qo as CommandPalette,
  Fu as DataTable,
  Au as Dialog,
  ku as Divider,
  Pu as DonutChart,
  Su as Drawer,
  Po as Dropdown,
  mo as EmptyState,
  Tu as FileUpload,
  xu as FormField,
  le as Icon,
  mu as Input,
  Iu as LineChart,
  zc as Navbar,
  Wc as NotificationCenter,
  So as Pagination,
  Du as Progress,
  wu as Radio,
  Eu as Select,
  Ha as Sidebar,
  _o as Skeleton,
  Mu as StatCard,
  pu as Switch,
  Nu as Tabs,
  bu as Textarea,
  Lc as ThemeToggle,
  Ou as Timeline,
  ro as ToastHost,
  Ru as Tooltip,
  lu as UserMenu,
  Vu as createApiClient,
  qe as cx,
  aa as filterNav,
  gu as formatDate,
  os as formatNumber,
  cs as formatRelative,
  ra as isNavItemActive,
  ot as notifications,
  ct as theme,
  Va as toasts,
  Wn as uid
};
