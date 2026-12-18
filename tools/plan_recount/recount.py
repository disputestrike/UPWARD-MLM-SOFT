#!/usr/bin/env python3
"""Upward Reward Plan: the independent recount of the shop's parallel-run export (format upward-plan-recount/2).

usage: python -I recount.py FILE [FILE ...] [--json]

Works every revision of every week of each export out again from the file alone, on the plan text's own numbers, and
compares each revision with what the shop's engine paid, to the cent; compares what each standing revision carries out
of its close ("after"); checks the corrections; judges every standing week's orders from the shop's own order records;
and checks that every order is in exactly one week. Written from plan/doc_rev166.txt ("the doc", cited as doc L<line>)
and FORMAT.md (cited as FORMAT "<section>"; "Rules settled while building" as F<n>; "Judging the orders" as J<n>; "What
the recount checks" as C<n>). It shares no code with the shop. Python 3 standard library only; money and points are
exact (int / Fraction, never float).

Follows the corrected FORMAT.md of 2026-12-18: after.carry as ordered entry lists [close, pay, full]; after.reached
records the highest of each rank of 2 or more hit at an active close while on and the title joined with, as it is at
join (a joining title of 1 is recorded as 1; a hit of rank 1 never is); after.country_off; J4 refunds cut to cents
each, left out only when more than 0 and reaching the subtotal; F7 released mentorship judged at the releasing pack's
hold time; F14 pay-back over partners on; F17 binary maximum from the rank hit at this close; checks.orders paid/later
have no end.

Exit 0 when everything in every file agrees to the cent, 1 when anything differs, 2 when a file cannot be read or is not
format upward-plan-recount/2, or when a time in it is one the recount's date arithmetic cannot carry past the calendar's
ends (years 1-9999): that is reported naming the field and its value, never as a traceback.

Units inside: points are integer THOUSANDTHS of a point (an order carries at most 2 decimals, so a pack's half and a
customer order's fifth stay whole); money is integer cents, worked out from exact Fractions and rounded per payment.
Before any work, the shape check (check_shape) reads the TYPE of every part of the file FORMAT describes, a revision's
"lines", "summary", "after", "corrections" and the file's "checks" included (whole number, true/false, text of FORMAT's
pattern, list, object). A time's pattern is FORMAT's shape only: "YYYY-MM-DD HH:MM:SS" (or "YYYY-MM-DD" for
smartship_due) naming a real calendar date and time; no range of years is imposed. Of those five parts it reads no
figure: no whole number there is range-checked. Once the file has loaded, nothing in "after" can make it unreadable
except a wrong shape or type. What stops a file loading is the same anywhere in it, "after" included: bytes that are
not gzip/UTF-8/JSON, or nesting deeper than Python's JSON reader goes (about 3000 levels); both are reported as the
file that cannot be read (exit 2), never a traceback. A whole number of any length loads (the run lifts Python's limit
on digits, sys.set_int_max_str_digits(0)) and is judged like any other figure: the shape check, or a difference
naming its field; so is a text figure of any length read with int() / Fraction (an order's price, points and
sold_points, an order record's amounts). While pay is worked out and orders are judged no figure of those five is
read: their figures are read only in the compare step, by the compare_* functions, check_corrections and the file
checks. JSON numbers with a fraction or exponent are kept as their own type (JNum) holding their exact text, never read
through float, and are printed (text and --json) as that exact number text; no text in the file can pass for one.
Nothing that walks a value from the file recurses on its nesting (jdump and norm keep their own stack), so a value
nested as deep as the reader loads is printed and compared in full.

Order judging (C6) takes from the shop only what FORMAT "Taken from the shop, not judged" lists: who each order belongs
to (buyer, customer, customer order or not, read from input.orders), the two match reasons in "skipped", the joiners,
the country switches, pending, and the customers seen before the plan. Pay is worked out from input.orders as given, so
a difference in the judging and a difference in the pay are reported separately.
"""
import gzip
import hashlib
import json
import re
import sys
from collections import defaultdict, Counter
from datetime import datetime, timedelta
from fractions import Fraction

FORMAT = 'upward-plan-recount/2'
WEEK = timedelta(days=7)
TS = '%Y-%m-%d %H:%M:%S'
MISSING = object()                                                              # a key not in the file

# ---------------------------------------------------------------------------------------------------------------------
# The plan's numbers, typed from doc_rev166.txt (never from the file). Ranks 0-8 as FORMAT.md "Rules" numbers them.
# ---------------------------------------------------------------------------------------------------------------------
PLAN = {
    'plan_family': 'upward-reward-v5',                       # FORMAT "The file": family
    'close_weekday': 1,                                       # doc L5: Monday 11 pm Lagos; F1
    'close_time_utc': '22:00:00',                             # F1: Monday 22:00:00 UTC
    'lagos_utc_offset_hours': 1,                              # F1: Nigeria keeps UTC+1 all year
    'own_points_closes': 4,                                   # doc L89: own points in the 28 days up to the close; F16
    'binary_rates': [[100, 10], [50, 6], [25, 4]],            # doc L9, L153, L186
    'active_points': 50,                                      # doc L117
    'carry_points': 25,                                       # doc L189, L704
    'carry_closes': 16,                                       # doc L189, L704
    'binary_leg_minimum': 250,                                # doc L188
    'pack_binary_share': [1, 2],                              # doc L187
    'customer_own_share': [1, 2],                             # doc L10, L89
    'customer_binary_share': [1, 5],                          # doc L187 (20%), L77
    'fast_start_per_point': [1, 5],                           # doc L8, L139 (20% of the pack's points)
    'mentorship_share': [1, 5],                               # doc L8, L146 (20% of that Fast Start)
    'retail_per_point': [6, 25],                              # doc L132 ($6 a bottle of 25 points)
    'sales_floor_per_point': [30, 25],                        # doc L6, F4
    'first_pack_only_points': [25, 50],                       # doc L81, F5
    'hold_days': 28,                                          # doc L13, L326, L708
    'hold_mentorship': True,                                  # doc L708
    'ranks': [                                                # doc L196-283 table, L190 maximums
        [0, 'No rank yet', 0, 0, 0, 250],
        [1, 'Brand Partner', 250, 250, 250, 250],
        [2, 'Star', 500, 1000, 500, 1000],
        [3, 'Manager', 3000, 4000, 3000, 2000],
        [4, 'Director', 7500, 10500, 7000, 4000],
        [5, 'Executive', 15000, 20000, 13000, 8000],
        [6, 'Diamond', 30000, 50000, 20000, 25000],
        [7, 'Crown Diamond', 50000, 300000, 50000, 30000],
        [8, 'Upward Crown Ambassador', 50000, 500000, 125000, 50000],
    ],
    # doc L160 (5,5,7,5,5,5,5) and the rank table's "Unilevel generations" column L225-279
    'unilevel': {'1': [2, 5], '2': [3, 5], '3': [4, 7], '4': [4, 5], '5': [6, 5], '6': [6, 5], '7': [7, 5]},
    'match': {'1': [4, 10], '2': [6, 5]},                    # doc L167, L244, L262
    'awards': {'2': 25, '3': 100, '4': 1000, '5': 2000},     # doc L227-254
    'award_halves': {'6': 3000, '7': 15000, '8': 30000},     # doc L263, L272, L281
    'superstar_ranks': [2, 3],                                # doc L227, L236, L288
    'superstar_closes': 4,                                    # doc L288 (28 days), F10
    # doc L174 (12 a year per rank, 6 at Manager), rank table Lifestyle column L237-282
    'lifestyle': {'3': [100, 6], '4': [250, 12], '5': [500, 12], '6': [1000, 12], '7': [2500, 12], '8': [5000, 12]},
    'pool_points_per_dollar': 50,                             # doc L181 (2% of points, one point pays one dollar L6)
    'pool_shares': {'6': 1, '7': 6, '8': 10},                # doc L181
    'customer_bonus': [[200, 15], [100, 10], [0, 5]],         # doc L132 (5% from the first reorder, 10% at 100, 15% at 200)
    'cap_percent': 45,                                        # doc L338-339, F14
    'never_cut': ['FS', 'Mentorship', 'Retail', 'CustBonus'],  # doc L341
    'owed_when_cut': ['Rank', 'Superstar', 'Lifestyle'],      # doc L343, F14
    'pay_partners_in_off_countries': False,                   # doc L5, F12
}
INFO_ONLY = {'version'}            # names that carry no number

# the same numbers in the form the engine uses (all from PLAN above, so every figure has one source)
TH = 1000                                                                     # thousandths of a point
RANK_NEED = [(r[0], r[2] * TH, r[3] * TH, r[4] * TH) for r in PLAN['ranks'] if r[0] >= 1]   # doc L285-286
BIN_MAX = {r[0]: r[5] * 100 for r in PLAN['ranks']}                           # cents; doc L190
GEN = {int(g): tuple(v) for g, v in PLAN['unilevel'].items()}                 # doc L160
MATCH = {int(k): tuple(v) for k, v in PLAN['match'].items()}                  # doc L167
AWARD = {int(k): v * 100 for k, v in PLAN['awards'].items()}                  # cents; doc L287
HALF = {int(k): v * 100 for k, v in PLAN['award_halves'].items()}             # cents; doc L287
LIFE = {int(k): (v[0] * 100, v[1]) for k, v in PLAN['lifestyle'].items()}     # cents, most a year; doc L174
SHARES = {int(k): v for k, v in PLAN['pool_shares'].items()}                  # doc L181
SAFE = set(PLAN['never_cut'])                                                 # doc L341
OWED_WAYS = PLAN['owed_when_cut']                                             # F14: taken Rank, then Superstar, then Lifestyle
FIRST_ONLY_TH = [x * TH for x in PLAN['first_pack_only_points']]              # F5 / J8 (thousandths)
FIRST_ONLY_H = [x * 100 for x in PLAN['first_pack_only_points']]              # J8 (hundredths)
FLOOR_NUM, FLOOR_DEN = PLAN['sales_floor_per_point']                          # $30 for every 25 points (doc L6, F4, J5)
LAGOS = timedelta(hours=PLAN['lagos_utc_offset_hours'])                       # F1

# FORMAT "Taken from the shop, not judged": the two reasons an order is left out at the match
MATCH_REASONS = [re.compile(r'^the email belongs to \d+ partners$'),
                 re.compile(r'^a customer order with no partner behind it$')]

AFTER_KEYS = ['bought', 'country_off', 'superstar_from', 'hold_until', 'enrolled_bought', 'own', 'carry', 'held', 'held_mentorship',
              'customers_seen', 'month_customer_points', 'month_customer_bonus_paid', 'reached', 'title',
              'second_half_month', 'month_levels', 'lifestyle_paid', 'owed']          # FORMAT "After a close"


# ---------------------------------------------------------------------------------------------------------------------
# small exact helpers
# ---------------------------------------------------------------------------------------------------------------------
def half_up_cents(dollars):
    """F13 / doc L709: each payment on exact figures, rounded to the nearest cent on its own, half up."""
    x = Fraction(dollars) * 100
    return (x.numerator * 2 + x.denominator) // (2 * x.denominator)


def down_cents(dollars):
    """doc L710: pool shares always rounded down."""
    x = Fraction(dollars) * 100
    return x.numerator // x.denominator


def round_half_away(x):
    """J5: to the nearest whole unit, half away from zero (exact)."""
    x = Fraction(x)
    if x < 0:
        return -round_half_away(-x)
    return (x.numerator * 2 + x.denominator) // (2 * x.denominator)


def trunc_units(s, per):
    """J4 / J5: a decimal text cut to 1/per (any further digits dropped), as an integer count of 1/per."""
    v = Fraction(s) * per
    if v < 0:
        return -((-v.numerator) // v.denominator)
    return v.numerator // v.denominator


def fmt_pts(th):
    """FORMAT "lines and their notes": points with no trailing zeros and no trailing point."""
    f = Fraction(th, TH)
    sign = '-' if f < 0 else ''
    f = abs(f)
    whole = f.numerator // f.denominator
    rest = f - whole
    if rest == 0:
        return sign + str(whole)
    digits = ''
    for _ in range(12):
        rest *= 10
        d = rest.numerator // rest.denominator
        digits += str(d)
        rest -= d
        if rest == 0:
            break
    return sign + str(whole) + '.' + digits.rstrip('0')


def fmt_2(n):
    """J5: "d.cc" / "n.nn" from a whole number of hundredths."""
    return '%d.%02d' % divmod(n, 100)


def sales_text(hc):
    """FORMAT summary.sales: dollars as text "d.cc", sales_hundredth_cents cut to whole cents (further digits dropped)"""
    c = abs(hc) // 100
    return ('-' if hc < 0 and c else '') + fmt_2(c)


class JNum:
    """a JSON number written with a fraction or an exponent, kept as its exact text: never read through float. No
    FORMAT figure is such a number, so the shape check reports it wherever it stands; rules read it exactly (norm).
    It stays its own type through printing (jdump writes its text as a bare JSON number), so no text can pose as one."""
    __slots__ = ('text',)

    def __init__(self, text):
        self.text = text

    def __repr__(self):
        return self.text

    __str__ = __repr__


def _jkey(k):
    """a dict key as json.dumps writes it"""
    if isinstance(k, str):
        return k
    if isinstance(k, JNum):
        return k.text
    if k is None or isinstance(k, (bool, int, float)):
        return json.dumps(k)
    raise TypeError('key %r is not JSON' % (k,))


def jdump(v, indent=None, sort_keys=False, default=None):
    """json.dumps, but a JNum is written as its exact number text (a bare JSON number, never a string) by type, so a
    text in the file that looks like a marker stays a JSON string. Same separators and indent layout as json.dumps.
    Iterative, with an explicit stack: a value nested to any depth prints in full, never a RecursionError."""
    out = []
    todo = [(v, 0)]                             # (value, level) to write, or (text, None) to write as it stands
    while todo:
        x, lvl = todo.pop()
        if lvl is None:
            out.append(x)
            continue
        if isinstance(x, JNum):
            out.append(x.text)
            continue
        if x is None or isinstance(x, (str, bool, int, float)):
            out.append(json.dumps(x))
            continue
        if isinstance(x, dict):
            items = [(_jkey(k), y) for k, y in x.items()]
            if sort_keys:
                items.sort(key=lambda kx: kx[0])
            keys = [json.dumps(k) + ': ' for k, _ in items]
            vals = [y for _, y in items]
            o, c = '{', '}'
        elif isinstance(x, (list, tuple)):
            keys, vals = [''] * len(x), list(x)
            o, c = '[', ']'
        elif default is not None:
            todo.append((default(x), lvl))
            continue
        else:
            raise TypeError('%r is not JSON' % (x,))
        if not vals:
            out.append(o + c)
            continue
        if indent is None:
            first, sep, last = o, ', ', c
        else:
            pad, pad0 = '\n' + ' ' * (indent * (lvl + 1)), '\n' + ' ' * (indent * lvl)
            first, sep, last = o + pad, ',' + pad, pad0 + c
        seq = []
        for j, (k, y) in enumerate(zip(keys, vals)):
            seq.append(((first if j == 0 else sep) + k, None))
            seq.append((y, lvl + 1))
        seq.append((last, None))
        todo.extend(reversed(seq))
    return ''.join(out)


def jtext(v, **kw):
    """json.dumps of what the file holds, a JSON number kept as text (JNum) shown as it was written"""
    return jdump(v, **kw)


def ts(s):
    return datetime.strptime(s, TS)


class TimeOverflow(Exception):
    """a time of the right shape that the recount's date arithmetic carries past the calendar's ends (years 1-9999):
    the file cannot be worked out. Carries the field and its value; run_file reports it (exit 2)."""


def shift(t, delta, field, value, onto=None):
    """t + delta, or TimeOverflow naming the field and its value. onto None: t is that field's time, so the message says
    delta carries it past the calendar. Otherwise onto names the time t is (another field's, with its value) and the
    message says delta was added to that one: the arithmetic as it was done."""
    try:
        return t + delta
    except OverflowError as ex:
        if onto is None:
            raise TimeOverflow('%s is %s: %s carries it past the calendar (%s)'
                               % (field, jdump(value), _span(delta), ex)) from None
        raise TimeOverflow('%s is %s: %s added to %s carries past the calendar (%s)'
                           % (field, jdump(value), _span(delta), onto, ex)) from None


def _span(delta):
    s = delta.days * 86400 + delta.seconds                     # whole seconds (no microseconds are ever used)
    if s % 86400 == 0:
        return '%+d day(s)' % (s // 86400)
    return '%+d hour(s)' % (s // 3600) if s % 3600 == 0 else '%+d second(s)' % s


def pts_th(s):
    v = Fraction(s) * TH
    if v.denominator != 1:
        raise ValueError('points with more than 3 decimals: %r' % s)
    return int(v)


def price_hc(s):
    """price in hundredths of a cent"""
    v = Fraction(s) * 10000
    if v.denominator != 1:
        raise ValueError('price with more than 4 decimals: %r' % s)
    return int(v)


def lagos(t, field, value):
    return shift(t, LAGOS, field, value)                                        # F1: UTC+1 all year


def hold_end(t, field, value):
    """F7: the 28 days end at 00:00 Lagos 29 days after the Lagos date of hold_from / signup_at (day 28 counts,
    doc L708). Returned in UTC. TimeOverflow (naming field and value) when that is past the calendar."""
    d = lagos(t, field, value)
    d = shift(datetime(d.year, d.month, d.day), timedelta(days=PLAN['hold_days'] + 1), field, value)
    return shift(d, -LAGOS, field, value)


def floor_cents(h):
    """J5: the floor for h hundredths of a point: the least whole number of cents c with c x 25 >= p x 3000
    (p = h/100), i.e. $30 for every 25 points rounded up to the cent (doc L6, F4)."""
    return -((-(h * FLOOR_NUM)) // FLOOR_DEN)              # c x 25 >= (h / 100) x 3000  <=>  c >= h x 30 / 25


def jsonable(v):
    """Fractions inside the recount's own after-state, shown as whole numbers when whole, else as text."""
    if isinstance(v, Fraction):
        return int(v) if v.denominator == 1 else str(v)
    if isinstance(v, dict):
        return {k: jsonable(x) for k, x in v.items()}
    if isinstance(v, (list, tuple)):
        return [jsonable(x) for x in v]
    return v


# ---------------------------------------------------------------------------------------------------------------------
# the engine: carries its own state from close to close (C2); one Engine per revision worked out
# ---------------------------------------------------------------------------------------------------------------------
class Engine:
    def __init__(self, first_close, customers_seen):
        self.first_close = first_close
        self.enr, self.up, self.line, self.kids = {}, {}, {}, {}   # tree; tuples, never changed once made (shared on clone)
        self.order = []                       # partners in the order they joined
        self.slots = {}                       # FORMAT "parent, side": a slot holds one partner
        self.country = {}                     # F12 / F3
        self.bought = set()                   # F6
        self.hold_end = {}                    # F7: end of the 28 days (UTC), None when it cannot be placed
        self.hold_listed = set()              # FORMAT after.hold_until: joined with hold_from or signup_at
        self.bb = set()                       # F9: bought_before
        self.ss_start = {}                    # F10 / F9: week index Superstar counts from
        self.ss_next = set()                  # F9: bought_before + first_site_pack_next, first pack still to come
        self.reached = {}                     # doc L701 / F9 (title counts as reached)
        self.title = {}                       # doc L291: highest rank ever hit, shown as title
        self.join_title = {}                  # FORMAT after.reached: the title joined with, as it is at join
        self.own = {}                         # who -> week index -> own points (doc L89, F16)
        self.carry = {}                       # who -> side -> [[week index, pay, full], ...] in arrival order
        #                                       (doc L187-189, L704; FORMAT after.carry; see add_carry in run_week)
        self.held = {}                        # F7: who -> [(fast start exact $, pack ref, hold time)]
        self.heldm = {}                       # F7 / doc L708: who -> [(cents, ref)]
        self.seen_c = set(customers_seen)     # F11
        self.mcust = {}                       # F11: repeat customer points this Lagos month
        self.cbpaid = {}                      # F11 / F12: customer bonus counted as paid this month (cents)
        self.mlev = {}                        # FORMAT after.month_levels: who -> [capped level >= 3, per active close]
        self.halves = {}                      # doc L287: (who, rank) -> (year, month) whose last close decides
        self.lived = {}                       # doc L174 / F15: (who, rank, year) -> Lifestyle payments made
        self.owed = {}                        # F14: who -> way -> cents owed from capped weeks

    def clone(self):
        """A copy to work an earlier revision out from, or to stand another revision on (C2)."""
        c = Engine.__new__(Engine)
        c.first_close = self.first_close
        c.enr, c.up, c.line, c.kids = dict(self.enr), dict(self.up), dict(self.line), dict(self.kids)
        c.order, c.slots, c.country = list(self.order), dict(self.slots), dict(self.country)
        c.bought, c.hold_end, c.hold_listed = set(self.bought), dict(self.hold_end), set(self.hold_listed)
        c.bb, c.ss_start, c.ss_next = set(self.bb), dict(self.ss_start), set(self.ss_next)
        c.reached, c.title, c.join_title = dict(self.reached), dict(self.title), dict(self.join_title)
        c.own = {w: dict(v) for w, v in self.own.items()}
        c.carry = {w: {s: [list(x) for x in b] for s, b in v.items()} for w, v in self.carry.items()}
        c.held = {w: list(v) for w, v in self.held.items()}
        c.heldm = {w: list(v) for w, v in self.heldm.items()}
        c.seen_c = set(self.seen_c)
        c.mcust, c.cbpaid = dict(self.mcust), dict(self.cbpaid)
        c.mlev = {w: list(v) for w, v in self.mlev.items()}
        c.halves, c.lived = dict(self.halves), dict(self.lived)
        c.owed = {w: dict(v) for w, v in self.owed.items()}
        return c

    # ------------------------------------------------------------------
    def week_index(self, t):
        """the close index whose week holds time t (week 1 = first_close; the end not included, F1)"""
        start = self.first_close - WEEK
        return (t - start) // WEEK + 1

    def close_of(self, k, field='first_close', value=MISSING):
        """FORMAT "After a close": a week is named by the time of its close, first_close + (k - 1) weeks (TimeOverflow
        when past the calendar). field / value: the time whose week it is (first_close itself when not given); the
        span is added to first_close, and the message says so."""
        fc = self.first_close.strftime(TS)
        if value is MISSING:
            return shift(self.first_close, (k - 1) * WEEK, field, fc).strftime(TS)
        return shift(self.first_close, (k - 1) * WEEK, field, value,
                     onto='first_close %s (naming its week by its close)'
                     % jdump(fc)).strftime(TS)

    def join(self, p, problems):
        w = p['id']
        if w in self.enr:
            problems.append('partner %s joins twice' % w)
            return
        e, par, side = p.get('enroller'), p.get('parent'), p.get('side')
        for x in (e, par):
            if x is not None and x not in self.enr:
                # FORMAT "A partner who joins": everyone above a joiner has joined by the same close
                problems.append('partner %s joins under %s, who has not joined' % (w, x))
        # FORMAT "A partner who joins": side is "left" or "right" under parent, both null when not placed; a slot holds
        # one partner. A bad side would silently drop the partner's volume from the binary, so it is reported.
        if par is not None or side is not None:
            if par is None or side not in ('left', 'right'):
                problems.append('partner %s placed with parent %r side %r (FORMAT: side is left or right under a parent)'
                                % (w, par, side))
                par = None
            elif (par, side) in self.slots:
                problems.append('partner %s placed in %s %s, a slot %s already holds (FORMAT: a slot holds one partner)'
                                % (w, par, side, self.slots[(par, side)]))
            else:
                self.slots[(par, side)] = w
        if p.get('country_on') not in (True, False):                   # FORMAT: country_on is true or false
            problems.append('partner %s joins with country_on %r (FORMAT: true or false); read as off'
                            % (w, p.get('country_on')))
        self.enr[w] = e
        self.up[w] = () if par is None else ((par, side),) + self.up.get(par, ())
        self.line[w] = () if e is None else (e,) + self.line.get(e, ())
        if e is not None:
            # doc L188 / FORMAT after.enrolled_bought: the side of the enroller's binary team the enrollee was placed
            # in when they joined (None when outside it)
            self.kids[e] = self.kids.get(e, ()) + ((w, dict(self.up[w]).get(e)),)
        self.order.append(w)
        self.country[w] = bool(p.get('country_on'))
        start_k = 'hold_from' if p.get('hold_from') else 'signup_at'
        start = p.get(start_k)
        # F7: the 28 days end at 00:00 Lagos 29 days after the Lagos date of hold_from (signup_at without it); there is
        # no lower bound (a partner can join before signup_at, FORMAT "A partner who joins"). doc L13, L326, L708.
        self.hold_end[w] = hold_end(ts(start), 'input.partners %s %s' % (w, start_k), start) if start else None
        if start:
            self.hold_listed.add(w)                                     # FORMAT after.hold_until
        elif not p.get('bought_before'):
            # without either the 28 days cannot be placed, so anything held for them is lost (F7 "otherwise it is
            # lost"). Reported, as it changes money.
            problems.append('partner %s joins with neither signup_at nor hold_from and has not bought: their 28 days '
                            'cannot be placed, Fast Start and mentorship for them are read as lost (F7)' % w)
        if p.get('bought_before'):
            self.bought.add(w)                                          # F9 / F6: bought from the start
            self.bb.add(w)
            if p.get('first_site_pack_at'):                             # F9: Superstar counts from it
                k = self.week_index(ts(p['first_site_pack_at']))
                # after.superstar_from names that week by its close: worked out here, so a close past the calendar
                # names this field (TimeOverflow)
                self.close_of(k, 'input.partners %s first_site_pack_at' % w, p['first_site_pack_at'])
                self.ss_start[w] = k
            elif p.get('first_site_pack_next'):
                self.ss_next.add(w)                                     # F9: their first pack in the plan
            # F9: a bought_before partner with neither: no Superstar
        # F9: a partner who never bought (no bought_before, old member or not) is a new buyer: Superstar counts from
        # their first pack (set in run_week), Fast Start on it as for anyone.
        if p.get('title') is not None:
            t = int(p['title'])
            if t > self.join_title.get(w, 0):
                self.join_title[w] = t                                  # FORMAT after.reached: recorded as at join
            if t > self.reached.get(w, 0):
                self.reached[w] = t                                     # F9: title counts as the rank reached
            if t > self.title.get(w, 0):
                self.title[w] = t                                       # doc L291 / L335: titles stay

    # ------------------------------------------------------------------
    def run_week(self, inp, close, idx):
        """Work one revision out. Returns (lines, summary, problems). lines: [partner, way, cents, before, note]."""
        problems = []
        pay = []                                   # [who, way, cents_before_cut, note]
        cs_ = close.strftime(TS)
        start = shift(close, -WEEK, 'close_at', cs_)
        cm = lagos(close, 'close_at', cs_)                                      # doc L707, F15
        nx = lagos(shift(close, WEEK, 'close_at', cs_), 'close_at', cs_)        # F15: the next close
        for p in inp.get('partners') or []:        # F3: joiners first
            self.join(p, problems)
        for w, on_ in (inp.get('country') or {}).items():           # F3: then country switches
            if w not in self.enr:
                problems.append('country switch for unknown partner %s' % w)
            self.country[w] = bool(on_)
        on = lambda w: self.country.get(w, False)                   # F12
        pending = {}
        for w, t_s in (inp.get('pending') or {}).items():
            # FORMAT pending: a partner waiting for a bank transfer, with the time the proof was uploaded, "always
            # before the close". An entry that breaks this is reported and not used (it could keep held money, F7).
            try:
                t_p = ts(t_s)
            except (TypeError, ValueError):
                problems.append('pending %s: time %r cannot be read; not used' % (w, t_s))
                continue
            if w not in self.enr:
                problems.append('pending for unknown partner %s; not used' % w)
                continue
            if t_p >= close:
                problems.append('pending %s uploaded %s, not before the close (FORMAT pending); not used' % (w, t_s))
                continue
            pending[w] = t_p

        orders = list(inp.get('orders') or [])
        # M3 / F2 / J9: the input lists its orders by the time they count at (same-second ties in the input's order).
        # A list out of that order is a difference of this revision, standing or earlier; the week is still worked out
        # in time order (the stable sort keeps same-second ties as listed).
        for a_o, b_o in zip(orders, orders[1:]):
            if ts(b_o['paid_at']) < ts(a_o['paid_at']):
                problems.append('input.orders are not in time order (F2, J9): %s at %s is listed after %s at %s; '
                                'worked out in time order' % (b_o.get('ref'), b_o['paid_at'], a_o.get('ref'),
                                                              a_o['paid_at']))
                break
        orders.sort(key=lambda o: ts(o['paid_at']))                 # F2: by the time they count at, stable
        # F7: a pack of theirs paid this week whose activated_at is earlier than its paid_at counts as a waiting proof
        # from its upload for the whole week
        waiting = {}
        for o in orders:
            if o.get('kind') == 'pack' and o.get('activated_at') and o.get('buyer') is not None:
                try:
                    a_t, p_t = ts(o['activated_at']), ts(o['paid_at'])
                except (TypeError, ValueError):
                    continue
                if a_t < p_t and (o['buyer'] not in waiting or a_t < waiting[o['buyer']]):
                    waiting[o['buyer']] = a_t

        def hold_open(w, t):
            """F7: open at t when t is before the end of the 28 days, or a proof uploaded before the end is waiting (a
            pending entry, or a pack of theirs paid this week with activated_at before paid_at). No lower bound."""
            end = self.hold_end.get(w)
            if end is None:
                return False
            if t < end:
                return True
            for x in (pending.get(w), waiting.get(w)):
                if x is not None and x < end:
                    return True
            return False

        def hold_ok(w, t):
            return hold_open(w, t) and on(w)                         # F7: "and their country is on"

        sales_hc = 0
        pts_all = 0
        pts_cust = 0
        pool_pts = 0
        new = defaultdict(lambda: {'left': 0, 'right': 0})          # this week's points by side, packs in full
        gens = defaultdict(lambda: defaultdict(int))                # unilevel volume by generation
        stv = defaultdict(int)                                      # enrollment line volume for rank
        legs = defaultdict(lambda: defaultdict(int))                # enrollment leg volume for rank
        retail = []
        carry = self.carry

        def add_carry(a, s, bp, full):
            """doc L187-189: unpaid points wait by the week they came in. FORMAT after.carry: each side is an ordered
            list of entries [week, pay, full] in the order the points arrived (F2); a new entry merges into the LAST
            entry only when both came in the same week at the same full:pay ratio (a pack's 2:1, otherwise 1:1).
            doc L189 uses carried points "oldest first" and L188 counts the unpaid pack points in full, so binary uses
            the entries in order and each entry's full goes down with its own pay. full = pay (reorder, customer
            fifth) or 2 x pay (pack half, exact in thousandths), so full stays whole."""
            c = carry.get(a)
            if c is None:
                c = carry[a] = {'left': [], 'right': []}
            b = c[s]
            if b:
                x = b[-1]
                # FORMAT after.carry: same week and same full:pay ratio (exact cross-multiplication; an entry with no
                # pay has no ratio and is never merged into or merged)
                if x[0] == idx and x[1] and bp and x[2] * bp == full * x[1]:
                    x[1] += bp
                    x[2] += full
                    return
            b.append([idx, bp, full])

        def add_own(w, pts):
            d = self.own.get(w)
            if d is None:
                d = self.own[w] = {}
            d[idx] = d.get(idx, 0) + pts

        def give_mentorship(e, fs_exact, ref, t):
            """F7 / F8 / doc L8, L146: 20% of the Fast Start, to the Fast Start earner's enroller."""
            g = self.enr.get(e)
            if g is None:
                return
            amt = half_up_cents(fs_exact * Fraction(*PLAN['mentorship_share']))   # F13: rounded on its own
            if g in self.bought:
                if on(g):                                            # F12
                    pay.append([g, 'Mentorship', amt, ref])
            elif PLAN['hold_mentorship'] and hold_ok(g, t):          # F7: mentorship held on the same terms
                self.heldm.setdefault(g, []).append((amt, ref))
            # otherwise lost (F7)

        def give_fast_start(e, fs_exact, ref, t):
            """doc L8, L139; F7; F8; F12. t = the time the hold is judged on."""
            if e in self.bought:
                if on(e):
                    pay.append([e, 'FS', half_up_cents(fs_exact), ref])
                    give_mentorship(e, fs_exact, ref, t)            # F8: only on Fast Start actually paid
                # F12: country off, Fast Start lost, and the mentorship on it
            elif hold_ok(e, t):
                self.held.setdefault(e, []).append((fs_exact, ref, t))   # F7: held for the free sign-up
            # otherwise lost (F7)

        for o in orders:
            ref, kind, who = o.get('ref'), o.get('kind'), o.get('buyer')
            fld = 'paid_at'
            try:
                t = ts(o['paid_at'])
                fld = 'points'
                pts = pts_th(o['points'])
                fld = 'price'
                hc = price_hc(o['price'])
            except (KeyError, ValueError, TypeError) as ex:
                problems.append('order %s %s cannot be read: %s' % (ref, fld, ex))
                continue
            if not (start <= t < close):                              # F1
                problems.append('order %s paid %s is outside the week' % (ref, o['paid_at']))
            if hc * FLOOR_DEN < pts * FLOOR_NUM * 10:                 # F4: at least $30 for every 25 points
                problems.append('order %s: $%s for %s points is under $30 a bottle (F4)' % (ref, o['price'], o['points']))
            if who not in self.enr:
                problems.append('order %s for unknown partner %s' % (ref, who))
                continue
            sales_hc += hc                                            # FORMAT "An order": price; doc L340
            pts_all += pts
            if kind == 'customer':
                pts_cust += pts
                add_own(who, pts // 2)                                          # doc L10, L89; F11: half as own
                retail.append((who, pts, ref))                                  # doc L132
                bp = pts // 5                                                   # doc L187, F11: a fifth to the binary
                for a, s in self.up[who]:                                       # doc L703: uplines only
                    add_carry(a, s, bp, bp)
                    new[a][s] += bp                                             # doc L77: 5 toward rank
                c = o.get('customer')
                if not c:                                                       # FORMAT "An order": customer code
                    problems.append('customer order %s has no customer code; read as a first order (F11)' % ref)
                else:
                    if c in self.seen_c:                                        # F11: repeat order
                        self.mcust[who] = self.mcust.get(who, 0) + pts
                    self.seen_c.add(c)
                continue                                                        # doc L85, L702: no unilevel, no line
            if kind not in ('pack', 'reorder'):
                problems.append('order %s has unknown kind %r' % (ref, kind))
                continue
            pool_pts += pts                                                     # doc L181, L290
            add_own(who, pts)                                                   # doc L89, L116
            if kind == 'pack':
                try:
                    sold = pts_th(o['sold_points']) if o.get('sold_points') is not None else pts
                except (ValueError, TypeError) as ex:
                    raise ValueError('order %s sold_points cannot be read: %s' % (ref, ex)) from None
                if sold in FIRST_ONLY_TH and who in self.bought:
                    problems.append('order %s: a %s-point pack by %s, who has already bought (first packs only, F5)'
                                    % (ref, fmt_pts(sold), who))
                hold_t = ts(o['activated_at']) if o.get('activated_at') else t  # F7: activated_at, else paid_at
                if hold_t > t:
                    # FORMAT activated_at / J7: the proof is uploaded before the pack is paid
                    problems.append('order %s activated %s, after it was paid %s (FORMAT activated_at)'
                                    % (ref, o['activated_at'], o['paid_at']))
                if who in self.ss_next:                                         # F9: first pack on this site
                    self.ss_start[who] = idx
                    self.ss_next.discard(who)
                if who not in self.bought:                                      # F6: first pack
                    self.bought.add(who)
                    self.ss_start[who] = idx                                    # F10, F9: new buyer
                    held, heldm = self.held.pop(who, []), self.heldm.pop(who, [])
                    # F7: everything held is paid when the first pack's hold time is before the end of the 28 days
                    # (doc L13, L326, L708; no lower bound); otherwise the first pack drops it.
                    end = self.hold_end.get(who)
                    if end is not None and hold_t < end and on(who):            # F12: off, lost
                        for fs_exact, fref, ft in held:
                            pay.append([who, 'FS', half_up_cents(fs_exact), fref])
                            # F7: its own mentorship, usual rules, judged at the hold time of the pack that releases it
                            give_mentorship(who, fs_exact, fref, hold_t)
                        for amt, mref in heldm:
                            pay.append([who, 'Mentorship', amt, mref])
                stv[who] += pts                                                 # doc L285: own pack points
                e = self.enr[who]
                if e is not None:
                    give_fast_start(e, Fraction(pts, TH) * Fraction(*PLAN['fast_start_per_point']), ref, hold_t)
                bp = pts * PLAN['pack_binary_share'][0] // PLAN['pack_binary_share'][1]   # doc L187: half for pay
            else:
                bp = pts                                                        # doc L187: reorders 100%
            for a, s in self.up[who]:
                add_carry(a, s, bp, pts)                                        # doc L188: 250 on full points
                new[a][s] += pts                                                # doc L285: packs in full
            below = who
            for g, a in enumerate(self.line[who], 1):                          # doc L285, L702
                gens[a][g] += pts
                stv[a] += pts
                legs[a][below] += pts
                below = a

        # ------------------------------------------------------------ the close
        lo = idx - PLAN['own_points_closes'] + 1                                # F16: this week and the three before
        o28 = {}
        for w in self.bought:                                                   # doc L89, F6
            ow = self.own.get(w)
            o28[w] = sum(v for k, v in ow.items() if lo <= k <= idx) if ow else 0
        full = lambda w: w in self.bought and o28[w] >= PLAN['active_points'] * TH      # doc L117

        for w, pts, ref in retail:                                              # F11: bought by the close; F12
            if w in self.bought and on(w):
                pay.append([w, 'Retail', half_up_cents(Fraction(pts, TH) * Fraction(*PLAN['retail_per_point'])), ref])

        # F7: at each close, held money of a partner whose hold is no longer open at the close is dropped; a partner
        # who has bought holds nothing (their first pack paid or dropped it).
        for w in list(set(self.held) | set(self.heldm)):
            if w in self.bought or not hold_open(w, close):
                self.held.pop(w, None)
                self.heldm.pop(w, None)

        # doc L704: expired points dropped first; under 25 own points (or not bought, doc L115) everything is cleared,
        # this week's points included
        for w in list(carry):
            if w not in self.bought or o28[w] < PLAN['carry_points'] * TH:
                del carry[w]
                continue
            for s in ('left', 'right'):
                # FORMAT after.carry: entries from weeks more than 15 closes back (carry_closes 16 in all) drop
                carry[w][s] = [x for x in carry[w][s] if x[0] > idx - PLAN['carry_closes']]

        hit = {}
        for w in self.order:                                                    # doc L285-286, L701
            h = 0
            if w in self.bought:                                                # doc L701: no rank before the first pack
                nw = new.get(w)
                small = min(nw['left'], nw['right']) if nw else 0
                lg = legs.get(w)
                big = max(lg.values()) if lg else 0
                vol = stv.get(w, 0)
                for r, a, b, leg in RANK_NEED:
                    if small >= a and vol - max(big - leg, 0) >= b:
                        h = r
            hit[w] = h
            if h > self.title.get(w, 0):
                self.title[w] = h                                               # doc L291 / FORMAT after.title: on or off

        for w in self.order:                                                    # doc L160, L167; doc L709
            if w not in self.bought or not hit[w] or not full(w) or not on(w):  # F12: unilevel lost when off
                continue
            gw = gens.get(w)
            if not gw:
                continue
            for g in range(1, 8):
                need, pct = GEN[g]
                v = gw.get(g, 0)
                if hit[w] >= need and v:
                    raw = Fraction(v, TH) * pct / 100
                    pay.append([w, 'Unilevel', half_up_cents(raw), 'gen %d' % g])
                    for lvl, a in enumerate(self.line[w][:2], 1):               # doc L709: on unilevel before rounding
                        mneed, mpct = MATCH[lvl]
                        if hit[a] >= mneed and full(a) and on(a):
                            pay.append([a, 'Match', half_up_cents(raw * mpct / 100), '%s gen %d' % (w, g)])

        ym = (cm.year, cm.month)                                                # doc L707, F15
        last = (nx.year, nx.month) != ym                                        # F15
        reached_before = dict(self.reached)
        for w in self.order:                                                    # awards (doc L287-289, L701)
            if w not in self.bought:
                continue
            h, act = hit[w], full(w)
            if act:
                # FORMAT after.month_levels: per active close, country on or off, the rank hit capped at the highest
                # reached before it, when that is 3 or more (doc L289, L706)
                v = min(h, reached_before.get(w, 0))
                if v >= min(LIFE):
                    self.mlev.setdefault(w, []).append(v)
            if act and on(w) and h > self.reached.get(w, 0):                    # doc L701; F12: hit while off not reached
                if h >= 2:                                                      # doc L287: ranks jumped past not paid
                    if h in HALF:
                        pay.append([w, 'Rank', HALF[h], 'rank %d first half' % h])
                        self.halves[(w, h)] = (ym[0] + 1, 1) if ym[1] == 12 else (ym[0], ym[1] + 1)
                    else:
                        pay.append([w, 'Rank', AWARD[h], 'rank %d' % h])
                        st = self.ss_start.get(w)                               # F10, F9
                        if h in PLAN['superstar_ranks'] and st is not None and idx <= st + PLAN['superstar_closes'] - 1:
                            pay.append([w, 'Superstar', AWARD[h], 'rank %d' % h])
                self.reached[w] = h
        if last:
            for (w, r), due in sorted(self.halves.items()):                     # doc L287: second halves
                if due == ym:
                    # the month after the first half every capped level is min(hit, reached >= r), so ">= r" counts
                    # the closes where the rank or higher was hit (doc L287)
                    if sum(1 for x in self.mlev.get(w, []) if x >= r) >= 2 and full(w) and on(w):   # F12
                        pay.append([w, 'Rank', HALF[r], 'rank %d second half' % r])
                    del self.halves[(w, r)]
            for w in self.order:                                                # doc L289, L706; F12; F15
                lv = sorted(self.mlev.get(w, []), reverse=True)
                if len(lv) >= 2 and full(w) and on(w):
                    r = lv[1]
                    amt, most = LIFE[r]
                    key = (w, r, ym[0])
                    if self.lived.get(key, 0) < most:                           # doc L174: a year per rank; F15
                        self.lived[key] = self.lived.get(key, 0) + 1
                        pay.append([w, 'Lifestyle', amt, 'rank %d' % r])
            self.mlev.clear()

        q = []                                                                  # pool: doc L181, L705
        for w in self.order:
            if w in self.bought and full(w) and on(w):                          # F12: no shares while off
                lvl = min(hit[w], reached_before.get(w, 0))
                if lvl in SHARES:
                    q.append((w, SHARES[lvl]))
        if q:
            base = Fraction(pool_pts, TH) / PLAN['pool_points_per_dollar']      # doc L181: customer orders left out
            tot = sum(s for _, s in q)
            for w, s in q:
                pay.append([w, 'Pool', down_cents(base * s / tot), '%d of %d shares' % (s, tot)])   # doc L710

        kids_bought = lambda w, x: any(k in self.bought and s == x for k, s in self.kids.get(w, ()))
        for w in self.order:                                                    # binary: doc L186-191
            c = carry.get(w)
            if c is None:                                                       # not bought / under 25: cleared above
                continue
            cl, cr = c['left'], c['right']
            L, R = sum(x[1] for x in cl), sum(x[1] for x in cr)
            FL, FR = sum(x[2] for x in cl), sum(x[2] for x in cr)
            mn = PLAN['binary_leg_minimum'] * TH
            if FL < mn or FR < mn:                                              # doc L188: 250 on full pack points
                continue
            if not (kids_bought(w, 'left') and kids_bought(w, 'right')):        # doc L188
                continue
            rate = next(rt for lim, rt in PLAN['binary_rates'] if o28[w] >= lim * TH)
            m = min(L, R)
            amt = min(half_up_cents(Fraction(m, TH) * rate / 100), BIN_MAX[hit[w]])   # doc L190 max; L291: rank hit that week
            if on(w):                                                           # F12: lost while off, carry used as if paid
                pay.append([w, 'Binary', amt, '%d%% of %s' % (rate, fmt_pts(m))])
            for s in ('left', 'right'):                                         # doc L189: matched points used up
                use = m                                                         # entries in order, oldest first
                b = c[s]                                                        # (doc L189; FORMAT after.carry)
                while b and use > 0:
                    x = b[0]
                    tk = min(use, x[1])
                    use -= tk
                    if tk == x[1]:
                        b.pop(0)
                    else:
                        # FORMAT after.carry: an entry used in part keeps full x (pay left) / pay (exact; whole, as
                        # full is pay or 2 x pay for points of at most 2 decimals)
                        f = Fraction(x[2]) * (x[1] - tk) / x[1]
                        x[2] = int(f) if f.denominator == 1 else f
                        x[1] -= tk

        for w in sorted(self.mcust):                                            # customer bonus: F11, doc L132, L184
            p = self.mcust[w]
            rate = next(rt for lim, rt in PLAN['customer_bonus'] if p >= lim * TH) if p > 0 else 0
            due = half_up_cents(Fraction(p, TH) * rate / 100) - self.cbpaid.get(w, 0)
            if due > 0 and full(w):
                if on(w):
                    pay.append([w, 'CustBonus', due, '%s points' % fmt_pts(p)])
                self.cbpaid[w] = self.cbpaid.get(w, 0) + due                    # F12: counts as paid when lost
        if last:                                                                # F11, F15
            self.mcust.clear()
            self.cbpaid.clear()

        for w in list(self.own):                                                # F16: the oldest drops at the next close
            d = self.own[w]
            for k in [k for k in d if k < lo]:
                del d[k]
            if not d:
                del self.own[w]

        # ------------------------------------------------------------ the cap (doc L338-343, F14, F13)
        # F14: lines of partners whose country is off were never added above (F12), so they count in neither total
        never = sum(x[2] for x in pay if x[1] in SAFE)
        cuttable = sum(x[2] for x in pay if x[1] not in SAFE)
        room_m = sales_hc * PLAN['cap_percent'] - never * 10000                 # millionths of a dollar
        lines = []
        cut, factor = False, None
        # doc L338-339; FORMAT summary. A week is capped ("cut": true) when the cap makes something pay less than
        # earned. doc L339's case where never-cut items alone pass 45% cuts "everything else"; when there is nothing
        # else, nothing is paid less and factor = room/cuttable has no denominator, so the week is not cut and factor is
        # null. This reading is ambiguous in the text (audit ruling); it agrees with the shop and moves no money.
        if cuttable > 0 and cuttable * 10000 > room_m:
            cut = True
            room = max(room_m, 0)
            den = cuttable * 10000
            factor = '%d/%d' % (room, den)
            for w, way, amt, note in pay:
                if way in SAFE:
                    lines.append([w, way, amt, amt, note])
                else:
                    after = amt * room // den                                   # F13: floor(before x room / cuttable)
                    if way in OWED_WAYS and amt > after:
                        ow = self.owed.setdefault(w, {})
                        ow[way] = ow.get(way, 0) + amt - after                  # F14: owed by way of earning
                    lines.append([w, way, after, amt, note])
        else:
            lines = [[w, way, amt, amt, note] for w, way, amt, note in pay]
            free = room_m - cuttable * 10000                                    # F14: room left after own pay
            who = [w for w in self.owed if on(w) and sum(self.owed[w].values()) > 0]   # F12: waits while off
            tot = sum(sum(self.owed[w].values()) for w in who)
            if who and free > 0:
                for w in sorted(who):
                    bal = sum(self.owed[w].values())
                    give = bal if free >= tot * 10000 else bal * free // (tot * 10000)
                    for way in OWED_WAYS:                                       # F14: Rank, Superstar, Lifestyle
                        tk = min(give, self.owed[w].get(way, 0))
                        if tk > 0:
                            lines.append([w, way, tk, tk, 'owed from a capped week'])
                            self.owed[w][way] -= tk
                            give -= tk
                    if not any(self.owed[w].values()):
                        del self.owed[w]
        lines = [x for x in lines if x[2] or x[3]]                              # FORMAT: 0 and 0 left out
        summary = {
            'week': idx,
            'month': '%04d-%02d' % ym,
            'month_end': last,
            'sales_hundredth_cents': sales_hc,
            'points': pts_all,
            'customer_points': pts_cust,
            'never_cut_cents': sum(x[3] for x in lines if x[1] in SAFE),
            # FORMAT summary: cuttable_cents leaves out owed money paid back (F14: paid from the room left after the
            # week's own pay)
            'cuttable_cents': cuttable,
            'before_cut_cents': sum(x[3] for x in lines),
            'paid_cents': sum(x[2] for x in lines),
            'cut': cut,
            'factor': factor,
        }
        return lines, summary, problems

    # ------------------------------------------------------------------
    def after(self, idx):
        """FORMAT "After a close": what the recount carries into the next close, in exactly FORMAT's units, codes and
        ordering, nothing empty, zero or false written."""
        cs = self.close_of
        a = {'bought': sorted(self.bought)}
        # FORMAT after.country_off: partners whose country is off at this close (F12), sorted
        a['country_off'] = sorted(w for w in self.order if not self.country.get(w, False))
        ss = {w: cs(k) for w, k in self.ss_start.items()}
        for w in self.ss_next:
            ss[w] = 'old'
        a['superstar_from'] = dict(sorted(ss.items()))
        a['hold_until'] = {w: self.hold_end[w].strftime(TS) for w in sorted(self.hold_listed)}
        eb = {}
        for e in sorted(self.kids):
            n = {'left': 0, 'right': 0}
            for k, s in self.kids[e]:
                if s in n and k in self.bought:
                    n[s] += 1
            d = {s: v for s, v in n.items() if v}
            if d:
                eb[e] = d
        a['enrolled_bought'] = eb
        lo = idx - PLAN['own_points_closes'] + 1
        own = {}
        for w in sorted(self.own):
            d = {cs(k): v for k, v in sorted(self.own[w].items()) if lo <= k <= idx and v}
            if d:
                own[w] = d
        a['own'] = own
        car = {}
        for w in sorted(self.carry):
            sides = {}
            for s in ('left', 'right'):
                # FORMAT after.carry: the entries exactly as kept, [close, pay, full], in order
                d = [[cs(k), p_, jsonable(f_)] for k, p_, f_ in self.carry[w][s] if p_ or f_]
                if d:
                    sides[s] = d
            if sides:
                car[w] = sides
        a['carry'] = car
        a['held'] = {w: sorted([[half_up_cents(x[0]), x[1]] for x in v], key=lambda y: (y[1], y[0]))
                     for w, v in sorted(self.held.items()) if v}
        a['held_mentorship'] = {w: sorted([[x[0], x[1]] for x in v], key=lambda y: (y[1], y[0]))
                                for w, v in sorted(self.heldm.items()) if v}
        a['customers_seen'] = sorted(self.seen_c)
        a['month_customer_points'] = {w: v for w, v in sorted(self.mcust.items()) if v}
        a['month_customer_bonus_paid'] = {w: v for w, v in sorted(self.cbpaid.items()) if v}
        # FORMAT after.reached: the highest of each rank of 2 or more hit at an active close while on (a hit of rank 1
        # carries no award and is never recorded) and the title joined with, recorded as it is at join (a joining title
        # of 1 is recorded as 1). self.reached holds both (join and the award loop raise it), and also a hit of rank 1;
        # a 1 there is recorded only when it is the joining title.
        a['reached'] = {w: v for w, v in sorted(self.reached.items())
                        if v >= 2 or (v >= 1 and self.join_title.get(w, 0) >= v)}
        a['title'] = {w: v for w, v in sorted(self.title.items()) if v}
        a['second_half_month'] = {'%s|%d' % k: '%04d-%02d' % v for k, v in sorted(self.halves.items())}
        a['month_levels'] = {w: list(v) for w, v in sorted(self.mlev.items()) if v}
        a['lifestyle_paid'] = {'%s|%d|%04d' % k: v for k, v in sorted(self.lived.items()) if v}
        a['owed'] = {w: {k: c for k, c in v.items() if c} for w, v in sorted(self.owed.items()) if any(v.values())}
        return a


# ---------------------------------------------------------------------------------------------------------------------
# judging the orders from order_records (FORMAT "Judging the orders", C6)
# ---------------------------------------------------------------------------------------------------------------------
def counted_time(r, first_open, field='order record'):
    """J2: paid_at, except a Smartship paid after 00:00 Lagos on its due day (D) and before D + 8 days, with D at or
    after the first week's open: it counts at D (doc L84, L189). TimeOverflow names field.smartship_due."""
    t = ts(r['paid_at'])
    due = r.get('smartship_due')
    if due:
        d = shift(datetime.strptime(due, '%Y-%m-%d'), -LAGOS, field + '.smartship_due', due)
        if d >= first_open and d < t < shift(d, timedelta(days=8), field + '.smartship_due', due):
            return d
    return t


def judge_record(r, rut):
    """J4-J7 for one order record seen at read_up_to rut. Returns (left_out_reason or None, kept lines, listed lines),
    kept lines as (line no, is_pack, hundredths as sold, hundredths kept, cents kept), listed as (line no, why)."""
    base_k = 'delivered_at' if r.get('delivered_at') else 'shipped_at' if r.get('shipped_at') else 'paid_at'
    base = r[base_k]                                                                  # J4: real payment time
    lim = shift(ts(base), timedelta(hours=30 * 24), 'order record %s %s' % (r.get('ref'), base_k), base)
    refunded, anyfull, counted = 0, False, 0
    for kind, amount, created in r.get('refunds') or []:
        c_t = ts(created)
        if c_t <= rut and c_t <= lim:                                                 # J1, J4
            counted += 1
            refunded += trunc_units(amount, 100)                                      # J4: whole cents, digits dropped
            if kind == 'refund_full':
                anyfull = True
    sub = trunc_units(r['subtotal'], 100)
    if anyfull or (refunded > 0 and refunded >= sub):                                 # J4: more than 0 and reach it
        return 'refunded within 30 days', [], []
    share = Fraction(sub - refunded, sub) if sub > 0 else Fraction(1)                 # J4: whole line when subtotal 0
    partial = refunded > 0                                                            # J5: "a part-refunded order"
    rate = Fraction(r['sales_rate'])
    if rate <= 0:
        rate = Fraction(1)                                                            # J5
    kept, listed, any_sold = [], [], False
    for li, ln in enumerate(r.get('lines') or []):
        is_pack, lp, ls = ln[0] is True, ln[1], ln[2]                                # M4: JSON true only
        hs = trunc_units(lp, 100)                                                     # J5: points as sold
        if hs > 0:
            any_sold = True
        hk = hs * share.numerator // share.denominator                               # J5: floor(hundredths x share)
        if hk <= 0:
            continue                                                                  # J5: dropped, not listed
        sc = trunc_units(ls, 100)                                                     # J5: whole cents
        d_sold = round_half_away(Fraction(sc) / rate)
        if d_sold < floor_cents(hs):
            listed.append((li, '$%s for %s points is under $30 a bottle' % (fmt_2(d_sold), fmt_2(hs))))
            continue
        d_kept = round_half_away(Fraction(sc) * share / rate)
        fk = floor_cents(hk)
        if partial and d_kept == fk - 1:
            d_kept = fk                                                               # J5: one cent under, raised
        if d_kept < fk:
            listed.append((li, '$%s for %s points is under $30 a bottle' % (fmt_2(d_kept), fmt_2(hk))))
            continue
        kept.append((li, is_pack, hs, hk, d_kept))
    if not kept and not listed:                                                       # J6
        return ('refunded within 30 days down to no points' if any_sold
                else 'under a hundredth of a point on every line'), [], []
    return None, kept, listed


def canon_order(o):
    """an input order in comparable form: every field as FORMAT "An order" writes it (price "d.cc", points "n.nn",
    times "YYYY-MM-DD HH:MM:SS"); a missing key and null are the same (FORMAT "A partner who joins")"""
    keys = ('ref', 'kind', 'buyer', 'customer', 'price', 'points', 'paid_at', 'activated_at', 'sold_points')
    return tuple((k, o.get(k)) for k in keys if o.get(k) is not None) + \
        tuple(sorted((k, jtext(v)) for k, v in o.items() if k not in keys and v is not None))


def show_order(c):
    d = dict(c)
    s = '%s %s %s $%s %s pts at %s' % (d.get('ref'), d.get('kind'), d.get('buyer'), d.get('price'), d.get('points'),
                                       d.get('paid_at'))
    for k, v in c:
        if k not in ('ref', 'kind', 'buyer', 'price', 'points', 'paid_at'):
            s += ' %s=%s' % (k, v)
    return s


def judge_week(recs, rut, shop_inp, shop_skipped, bought0):
    """J1-J9 for one standing revision. recs: (counted time, record index, record) whose counted time falls in the week.
    shop_inp / shop_skipped are read ONLY for what FORMAT "Taken from the shop, not judged" allows: who each order belongs
    to (buyer, customer order or not, customer), the two match reasons, and the order of same-second orders (J9).
    bought0: partners who have bought before the week's first order, by the recount's own state (J8).
    Returns (orders, skipped, problems)."""
    owner, pos = {}, {}
    for i, o in enumerate(shop_inp):
        ref = o.get('ref')
        pos.setdefault(ref, i)                                                        # J9: the input's order
        owner.setdefault(ref, (o.get('buyer'), o.get('kind') == 'customer', o.get('customer')))
    matched_out = {}
    for i, s in enumerate(shop_skipped):
        if any(rx.match(str(s.get('why'))) for rx in MATCH_REASONS):
            matched_out.setdefault(s.get('ref'), s.get('why'))
        pos.setdefault(s.get('ref'), len(shop_inp) + i)
    problems = []
    judged = []
    for t, ri, r in recs:
        if ts(r['paid_at']) > rut:                                                   # J1: not seen
            continue
        out, kept, listed = judge_record(r, rut)
        judged.append((t, pos.get(r['ref'], 1 << 30), ri, r, out, kept, listed))
    judged.sort(key=lambda x: (x[0], x[1], x[2]))                                    # J9
    skipped_judged, skipped_match = [], []
    orders = []
    bought = set(bought0)
    for t, _, ri, r, out, kept, listed in judged:
        ref = r['ref']
        if out:
            skipped_judged.append({'ref': ref, 'why': out})
            continue
        for li, why in listed:
            skipped_judged.append({'ref': ref, 'why': why})
        if not kept:
            continue
        if ref in matched_out:                                                        # FORMAT: the match, from the shop
            skipped_match.append({'ref': ref, 'why': matched_out[ref]})
            if ref in owner:
                problems.append('order %s is in input.orders and left out at the match (%s)' % (ref, matched_out[ref]))
            continue
        if ref not in owner:
            problems.append('order %s: %d line(s) kept by the judging, but the shop neither counts it nor leaves it '
                            'out at the match' % (ref, len(kept)))
            continue
        buyer, is_cust, cust = owner[ref]
        paid_s = t.strftime(TS)
        if is_cust:                                                                   # J8: one summed customer order
            o = {'ref': ref, 'kind': 'customer', 'buyer': buyer, 'customer': cust,
                 'price': fmt_2(sum(x[4] for x in kept)), 'points': fmt_2(sum(x[3] for x in kept)), 'paid_at': paid_s}
            orders.append(o)
            continue
        proof = r.get('proof_applied')
        act = proof if proof and ts(proof) < ts(r['paid_at']) else None              # J7
        for li, is_pack, hs, hk, dk in kept:                                          # J8: one input order per kept line
            kind = 'pack' if is_pack else 'reorder'
            if is_pack and hs in FIRST_ONLY_H and buyer in bought:
                kind = 'reorder'                                                      # J8 / F5: first packs only
            o = {'ref': ref, 'kind': kind, 'buyer': buyer, 'price': fmt_2(dk), 'points': fmt_2(hk), 'paid_at': paid_s}
            if kind == 'pack':
                if act:
                    o['activated_at'] = act
                if hk != hs:
                    o['sold_points'] = fmt_2(hs)
                bought.add(buyer)                                                     # J8: packs earlier in the week count
            orders.append(o)
    return orders, skipped_judged + skipped_match, problems


def compare_judging(mine_orders, mine_skipped, shop_orders, shop_skipped):
    """C6: the judged orders equal input.orders (every field, in order) and skipped (the list in order)."""
    diffs = []
    a = [canon_order(o) for o in shop_orders]
    b = [canon_order(o) for o in mine_orders]
    if a != b:
        ga, gb = defaultdict(list), defaultdict(list)
        for c in a:
            ga[dict(c)['ref']].append(c)
        for c in b:
            gb[dict(c)['ref']].append(c)
        any_ref = False
        for ref in sorted(set(ga) | set(gb), key=str):
            if Counter(ga.get(ref, [])) != Counter(gb.get(ref, [])):
                any_ref = True
                diffs.append({'kind': 'judging', 'field': 'input.orders', 'ref': ref,
                              'shop': [show_order(c) for c in ga.get(ref, [])] or None,
                              'recount': [show_order(c) for c in gb.get(ref, [])] or None})
        if not any_ref:
            i = next(i for i in range(min(len(a), len(b))) if a[i] != b[i])
            diffs.append({'kind': 'judging', 'field': 'input.orders order', 'ref': dict(a[i])['ref'],
                          'shop': 'position %d is %s' % (i, dict(a[i])['ref']),
                          'recount': 'position %d is %s' % (i, dict(b[i])['ref'])})
    sa = [(s.get('ref'), s.get('why')) for s in shop_skipped]
    sb = [(s['ref'], s['why']) for s in mine_skipped]
    if sa != sb:
        ca, cb = Counter(sa), Counter(sb)
        if ca == cb:
            i = next(i for i in range(len(sa)) if sa[i] != sb[i])
            diffs.append({'kind': 'judging', 'field': 'skipped order', 'ref': sa[i][0],
                          'shop': 'position %d is %s' % (i, sa[i][0]), 'recount': 'position %d is %s' % (i, sb[i][0])})
        else:
            for x in sorted((ca - cb).elements(), key=str):
                diffs.append({'kind': 'judging', 'field': 'skipped', 'ref': x[0], 'shop': x[1], 'recount': None})
            for x in sorted((cb - ca).elements(), key=str):
                diffs.append({'kind': 'judging', 'field': 'skipped', 'ref': x[0], 'shop': None, 'recount': x[1]})
    return diffs


# ---------------------------------------------------------------------------------------------------------------------
# checks and comparison
# ---------------------------------------------------------------------------------------------------------------------
def check_rules(rules):
    """C1: every number in the file's rules against the plan text's (PLAN above)."""
    out = []
    if not isinstance(rules, dict):
        return ['rules missing or not an object']
    for k in sorted(set(PLAN) | set(rules)):
        if k in INFO_ONLY:
            continue
        if k not in rules:
            out.append('rules: %s missing (plan: %s)' % (k, json.dumps(PLAN[k])))
        elif k not in PLAN:
            out.append('rules: %s = %s is not a plan number the recount knows' % (k, jtext(rules[k])))
        elif norm(rules[k]) != norm(PLAN[k]):
            out.append('rules: %s = %s, plan text says %s' % (k, jtext(rules[k]), json.dumps(PLAN[k])))
    return out


def norm(v):
    """a rules value in a form to compare with the plan's, numbers exact. Iterative (an explicit stack), so a value
    nested to any depth is compared, never a RecursionError."""
    root = [None]
    todo = [(v, root, 0)]
    while todo:
        x, into, at = todo.pop()
        if isinstance(x, dict):
            into[at] = new = {}
            for k in x:
                new[str(k)] = None                  # the keys in their order; the values filled in below
            todo.extend((y, new, str(k)) for k, y in reversed(list(x.items())))   # the last of equal keys wins
        elif isinstance(x, (list, tuple)):
            into[at] = new = [None] * len(x)
            todo.extend((y, new, j) for j, y in reversed(list(enumerate(x))))
        else:
            into[at] = _norm_one(x)
    return root[0]


def _norm_one(v):
    if isinstance(v, bool) or v is None or isinstance(v, str):
        return v
    if isinstance(v, JNum):                     # exact from its text; an exponent past 30 is never a plan number
        m = re.fullmatch(r'-?[0-9]+(?:\.[0-9]+)?(?:[eE]([-+]?[0-9]+))?', v.text)
        if m and (m.group(1) is None or abs(int(m.group(1))) <= 30):
            return Fraction(v.text)
        return ('not a plan number', v.text)
    return Fraction(v)


def line_key(x):
    p, way, c, b, note = x
    return (p, way, note, int(c), int(b))


def compare_week(mine, msum, wk):
    """C3: lines as a multiset, then per partner and way, then the summary. Returns a list of difference dicts."""
    diffs = []
    shop = [line_key(x) for x in wk.get('lines') or []]
    rec = [line_key(x) for x in mine]
    cs, cr = Counter(shop), Counter(rec)
    only_s, only_r = cs - cr, cr - cs
    if only_s or only_r:
        grp = defaultdict(lambda: [[], []])
        for k, n in only_s.items():
            grp[(k[0], k[1], k[2])][0] += [(k[3], k[4])] * n
        for k, n in only_r.items():
            grp[(k[0], k[1], k[2])][1] += [(k[3], k[4])] * n
        for (p, way, note), (s, r) in sorted(grp.items()):
            diffs.append({'kind': 'line', 'partner': p, 'way': way, 'note': note,
                          'shop_cents': sum(c for c, _ in s), 'recount_cents': sum(c for c, _ in r),
                          'shop_before_cut_cents': sum(b for _, b in s), 'recount_before_cut_cents': sum(b for _, b in r),
                          'shop_lines': len(s), 'recount_lines': len(r)})
    tot_s, tot_r = defaultdict(lambda: [0, 0]), defaultdict(lambda: [0, 0])
    for k in shop:
        tot_s[(k[0], k[1])][0] += k[3]; tot_s[(k[0], k[1])][1] += k[4]
    for k in rec:
        tot_r[(k[0], k[1])][0] += k[3]; tot_r[(k[0], k[1])][1] += k[4]
    for pw in sorted(set(tot_s) | set(tot_r)):
        if tot_s.get(pw, [0, 0]) != tot_r.get(pw, [0, 0]):
            diffs.append({'kind': 'total', 'partner': pw[0], 'way': pw[1],
                          'shop_cents': tot_s.get(pw, [0, 0])[0], 'recount_cents': tot_r.get(pw, [0, 0])[0],
                          'shop_before_cut_cents': tot_s.get(pw, [0, 0])[1],
                          'recount_before_cut_cents': tot_r.get(pw, [0, 0])[1]})
    ss = wk.get('summary') or {}
    # M2: the summary's keys are exactly FORMAT's; each missing or extra key is a difference
    for k in SUMMARY_KEYS:
        if k not in ss:
            diffs.append({'kind': 'summary', 'field': k, 'shop': 'missing (FORMAT summary lists it)',
                          'recount': sales_text(msum['sales_hundredth_cents']) if k == 'sales' else msum.get(k)})
    for k in sorted(set(ss) - set(SUMMARY_KEYS), key=str):
        diffs.append({'kind': 'summary', 'field': k, 'shop': ss[k], 'recount': 'not a FORMAT summary key'})
    for k in SUMMARY_KEYS:
        if k == 'sales' or k not in ss:
            continue
        a, b = ss.get(k), msum.get(k)
        same = a == b
        if not same and k == 'factor' and a and b:
            try:
                same = Fraction(a.replace(' ', '')) == Fraction(b)
            except (ValueError, ZeroDivisionError, AttributeError):
                same = False
        if not same:
            diffs.append({'kind': 'summary', 'field': k, 'shop': a, 'recount': b})
    if 'sales' in ss:
        # FORMAT summary: sales is dollars as text "d.cc", sales_hundredth_cents cut to whole cents. The shape check has
        # already refused anything else (exit 2), so v is such a text: read as whole cents, exactly; a different figure
        # is a difference. M5: both shown in dollars.
        # Compared as digit text, never through int() (a text of thousands of digits is simply a difference); leading
        # zeros of the dollars are left as they are (FORMAT's "d.cc" does not forbid them): "007.50" reads as $7.50.
        v = ss['sales']
        mine = sales_text(msum['sales_hundredth_cents'])
        if _d2_figure(v) != _d2_figure(mine):
            diffs.append({'kind': 'summary', 'field': 'sales', 'shop': v, 'recount': mine})
    return diffs


def _d2_figure(v):
    """a "d.cc" text as (sign, dollars digits without leading zeros, cents digits): equal exactly when the figures are"""
    neg = v.startswith('-')
    d, c = v.lstrip('-').split('.')
    d = d.lstrip('0') or '0'
    return (neg and (d, c) != ('0', '00'), d, c)


def compare_after(mine, shop):
    """C4: after, key by key, against what the recount carries into the next close (FORMAT "After a close")."""
    diffs = []
    if not isinstance(shop, dict):
        return [{'kind': 'after', 'key': None, 'partner': None, 'shop': shop, 'recount': 'an object'}]
    for k in AFTER_KEYS + sorted(set(shop) - set(AFTER_KEYS)):
        if k not in mine:
            diffs.append({'kind': 'after', 'key': k, 'partner': None, 'shop': 'present', 'recount': 'not a FORMAT key'})
            continue
        if k not in shop:
            diffs.append({'kind': 'after', 'key': k, 'partner': None, 'shop': None, 'recount': 'present'})
            continue
        a, b = shop[k], mine[k]
        if isinstance(b, list):
            if a != b:
                sa = set(a) if isinstance(a, list) else set()
                sb = set(b)
                for x in sorted(sa - sb, key=str):
                    diffs.append({'kind': 'after', 'key': k, 'partner': x, 'shop': 'listed', 'recount': None})
                for x in sorted(sb - sa, key=str):
                    diffs.append({'kind': 'after', 'key': k, 'partner': x, 'shop': None, 'recount': 'listed'})
                if sa == sb:
                    diffs.append({'kind': 'after', 'key': k, 'partner': None, 'shop': 'other order or repeats',
                                  'recount': 'sorted, once each'})
            continue
        if not isinstance(a, dict):
            diffs.append({'kind': 'after', 'key': k, 'partner': None, 'shop': a, 'recount': 'an object'})
            continue
        for p in sorted(set(a) | set(b), key=str):
            if a.get(p) != b.get(p):
                diffs.append({'kind': 'after', 'key': k, 'partner': p, 'shop': a.get(p), 'recount': b.get(p)})
    return diffs


def step_diff(new_lines, old_lines):
    """FORMAT corrections: the new revision's cents less the old one's, per partner and way, where they differ"""
    d = defaultdict(int)
    for x in new_lines:
        d[(x[0], x[1])] += int(x[2])
    for x in old_lines:
        d[(x[0], x[1])] -= int(x[2])
    return {k: v for k, v in d.items() if v}


def check_corrections(wk, revs, mine_lines):
    """C5: for each step from one revision to the next, the corrections listed for it equal the new revision's lines
    less the old one's, per partner and way: as the recount worked the revisions out (mine_lines: revision -> lines, or
    missing when not worked out) and as the shop wrote them; and revision 1 plus every correction equals the standing
    week. revs: revision -> the revision's dict, 1..n."""
    out = []
    n = max(revs)
    listed = defaultdict(lambda: defaultdict(int))
    for c in wk.get('corrections') or []:
        try:
            fr, to, p, way, cents = c[0], c[1], c[2], c[3], c[4]
            if not (isinstance(fr, int) and isinstance(to, int) and to == fr + 1 and 1 <= fr and to <= n) \
                    or not isinstance(cents, int) or isinstance(cents, bool) or cents == 0:
                raise ValueError
        except (IndexError, TypeError, ValueError, KeyError):
            out.append({'kind': 'corrections', 'step': None, 'partner': None, 'way': None, 'listed': jtext(c),
                        'shop': None, 'recount': None,
                        'text': 'correction %s is not [r, r+1, partner, way, non-zero cents, close] for a step of this '
                                'week (FORMAT corrections)' % show_correction(c)})
            continue
        listed[(fr, to)][(p, way)] += cents
    for r in range(1, n):
        lst = {k: v for k, v in listed.get((r, r + 1), {}).items() if v}
        shop_d = step_diff(revs[r + 1].get('lines') or [], revs[r].get('lines') or [])
        mine_d = step_diff(mine_lines[r + 1], mine_lines[r]) if (r in mine_lines and r + 1 in mine_lines) else None
        for k in sorted(set(lst) | set(shop_d) | set(mine_d or {})):
            l_v, s_v = lst.get(k, 0), shop_d.get(k, 0)
            m_v = None if mine_d is None else mine_d.get(k, 0)
            if l_v != s_v or (m_v is not None and l_v != m_v):
                out.append({'kind': 'corrections', 'step': '%d->%d' % (r, r + 1), 'partner': k[0], 'way': k[1],
                            'listed': l_v, 'shop': s_v, 'recount': m_v})
    # revision 1 plus every correction equals the week as it stands
    tot = defaultdict(int)
    for st in listed.values():
        for k, v in st.items():
            tot[k] += v
    for name, first, last in (('shop', revs[1].get('lines') or [], wk.get('lines') or []),
                              ('recount', mine_lines.get(1), mine_lines.get(n))):
        if first is None or last is None:
            continue
        d = step_diff(last, first)
        for k in sorted(set(d) | set(k for k, v in tot.items() if v)):
            if d.get(k, 0) != tot.get(k, 0):
                out.append({'kind': 'corrections', 'step': '1+all->%d (%s lines)' % (n, name), 'partner': k[0],
                            'way': k[1], 'listed': tot.get(k, 0), 'shop': d.get(k, 0) if name == 'shop' else None,
                            'recount': d.get(k, 0) if name == 'recount' else None})
    return out


def check_read_up_to(rv, inp, close):
    """FORMAT "A week": read_up_to is the time the shop read its records up to for this revision. It must be at or after
    the close, and no order or proof in the input can be later than it (J1). Partner facts are the shop's own (FORMAT
    "Taken from the shop") and are not judged against it."""
    out = []
    try:
        r = ts(rv.get('read_up_to'))
    except (TypeError, ValueError):
        return ['read_up_to %r cannot be read (FORMAT "A week")' % (rv.get('read_up_to'),)]
    if r < close:
        out.append('read_up_to %s is before the close (FORMAT "A week")' % rv.get('read_up_to'))
    late = []
    for o in inp.get('orders') or []:
        for k in ('paid_at', 'activated_at'):
            if isinstance(o.get(k), str) and o[k] > rv['read_up_to']:
                late.append('%s %s %s' % (o.get('ref'), k, o[k]))
    for w, t in (inp.get('pending') or {}).items():
        if isinstance(t, str) and t > rv['read_up_to']:
            late.append('pending %s %s' % (w, t))
    if late:
        out.append('input later than read_up_to %s: %s' % (rv['read_up_to'], ', '.join(late[:5])
                                                             + (' and %d more' % (len(late) - 5) if len(late) > 5 else '')))
    return out


def describe(d):
    k = d['kind']
    if k in ('line', 'total'):
        s = '%s %s%s: shop %s recount %s' % (d['partner'], d['way'], (' "%s"' % d['note']) if k == 'line' else ' (total)',
                                            money(d['shop_cents'], d['shop_before_cut_cents']),
                                            money(d['recount_cents'], d['recount_before_cut_cents']))
        if k == 'line' and (d['shop_lines'] != 1 or d['recount_lines'] != 1):
            s += ' [%d vs %d lines]' % (d['shop_lines'], d['recount_lines'])
        return s
    if k == 'summary':
        f = d['field']
        return 'summary %s: shop %s recount %s' % (f, show_summary(f, d['shop'], True), show_summary(f, d['recount'],
                                                                                                     False))
    if k == 'after':
        return 'after %s %s: shop %s recount %s' % (d['key'], d['partner'], show_after(d['key'], d['shop']),
                                                   show_after(d['key'], d['recount']))
    if k == 'judging':
        return 'judging %s %s: shop %s recount %s' % (d['field'], d['ref'], jtext(d['shop']),
                                                     jtext(d['recount']))
    if k == 'corrections':
        if d.get('text'):
            return d['text']
        return 'corrections %s %s %s: listed %s, shop lines give %s, recount lines give %s' % (
            d['step'], d['partner'], d['way'], *(dollars(d[x]) if is_int(d[x]) else d[x]
                                                 for x in ('listed', 'shop', 'recount')))
    if k in ('problem', 'coverage', 'not worked out'):
        return '%s: %s' % (k, d['text'])
    return d.get('text', str(d))


def dollars(c):
    """M5: whole cents as dollars with 2 decimals"""
    return '%s$%d.%02d' % (('-' if c < 0 else '',) + divmod(abs(c), 100))


def dollars_hc(hc):
    """M5: hundredths of a cent as dollars: 2 decimals when whole cents, else the exact 4 (FORMAT keeps them)"""
    if hc % 100 == 0:
        return dollars(hc // 100)
    return '%s$%d.%04d' % (('-' if hc < 0 else '',) + divmod(abs(hc), 10000))


def show_summary(field, v, shop):
    """M5: a summary figure in a difference line, money in dollars (the shop's sales text shown as it reads)"""
    if field == 'sales' and isinstance(v, str) and re.fullmatch(r'-?[0-9]+\.[0-9]{2}', v):
        return ('-$' + v[1:]) if v.startswith('-') else '$' + v
    if is_int(v):
        if field == 'sales_hundredth_cents':
            return dollars_hc(v)
        if field.endswith('_cents'):
            return dollars(v)
        return str(v)
    return v if isinstance(v, str) else jtext(v)


def money(c, b):
    return dollars(c) if c == b else '%s (before cut %s)' % (dollars(c), dollars(b))


def show_after(key, v):
    """M5: an after value in a difference line, its money in dollars (FORMAT "After a close": held and
    held_mentorship [[cents, order], ...], owed {way: cents}, month_customer_bonus_paid cents); the rest as JSON"""
    if key in ('held', 'held_mentorship') and isinstance(v, list) and \
            all(isinstance(x, list) and len(x) == 2 and is_int(x[0]) for x in v):
        return '[%s]' % ', '.join('[%s, %s]' % (dollars(x[0]), jtext(x[1])) for x in v)
    if key == 'owed' and isinstance(v, dict) and all(is_int(c) for c in v.values()):
        return '{%s}' % ', '.join('%s: %s' % (jtext(w), dollars(c)) for w, c in v.items())
    if key == 'month_customer_bonus_paid' and is_int(v):
        return dollars(v)
    return jtext(v)


def show_correction(c):
    """M5: a correction as listed, [from, to, partner, way, cents, pay_close], its cents in dollars"""
    if isinstance(c, list) and len(c) == 6 and is_int(c[4]):
        return '[%s]' % ', '.join(dollars(x) if j == 4 else jtext(x) for j, x in enumerate(c))
    return jtext(c)


# ---------------------------------------------------------------------------------------------------------------------
# the file's shape (FORMAT.md). Checked before anything is worked out or compared: content that does not have the shape
# FORMAT describes makes the file one that cannot be read (exit 2, with the place and the reason), never a crash, and
# never a value read loosely (the text "false" read as true, cents "1250" or 12.5 read as a number). Only what FORMAT
# states is enforced: booleans are JSON true/false, whole numbers are JSON integers (not true/false, not text), and
# decimal texts follow FORMAT's own pattern ("d.cc", "n.nn", "2 decimals", "up to 4 decimals").
# ---------------------------------------------------------------------------------------------------------------------
class ShapeError(ValueError):
    """the file's content does not have the shape FORMAT.md describes: the file cannot be read"""


_GOOD_TIMES = set()                                                             # (text, format) already read
TS_RX = re.compile(r'[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}')    # FORMAT: UTC YYYY-MM-DD HH:MM:SS
DAY_RX = re.compile(r'[0-9]{4}-[0-9]{2}-[0-9]{2}')                             # FORMAT smartship_due
MONTH_RX = re.compile(r'[0-9]{4}-[0-9]{2}')                                    # FORMAT summary.month
D2_RX = re.compile(r'[0-9]+\.[0-9]{2}')                     # FORMAT price "d.cc", subtotal "as text (2 decimals)"
UP2_RX = re.compile(r'[0-9]+(\.[0-9]{1,2})?')               # FORMAT points "at most 2 decimals, n.nn"
UP4_RX = re.compile(r'[0-9]+(\.[0-9]{1,4})?')               # FORMAT order_records line points "up to 4 decimals"
DEC_RX = re.compile(r'-?[0-9]+(\.[0-9]+)?')                 # FORMAT "as text": a decimal, digits not fixed
SUMMARY_KEYS = ['week', 'month', 'month_end', 'sales_hundredth_cents', 'sales', 'points', 'customer_points',
                'never_cut_cents', 'cuttable_cents', 'before_cut_cents', 'paid_cents', 'cut', 'factor']  # FORMAT summary
CHECK_ORDER_KEYS = ['paid', 'in_weeks', 'later', 'missing', 'in_weeks_only']   # FORMAT "The file": checks.orders


def is_int(v):
    return isinstance(v, int) and not isinstance(v, bool)


def _bad(path, v, want):
    s = 'missing' if v is MISSING else jtext(v)
    if len(s) > 70:
        s = s[:67] + '...'
    raise ShapeError('%s is %s; FORMAT says %s' % (path, s, want))


def s_int(path, v, lo=None, hi=None, null=False):
    if null and v in (None, MISSING):
        return
    if not is_int(v) or (lo is not None and v < lo) or (hi is not None and v > hi):
        rng = '' if lo is None else (' from %d' % lo if hi is None else ' from %d to %d' % (lo, hi))
        _bad(path, v, 'a whole number%s (a JSON integer, not text or true/false)' % rng)


def s_bool(path, v, null=False):
    if null and v in (None, MISSING):
        return
    if not isinstance(v, bool):
        _bad(path, v, 'true or false (JSON true/false)')


def s_str(path, v, null=False):
    if null and v in (None, MISSING):
        return
    if not isinstance(v, str):
        _bad(path, v, 'text')


def s_rx(path, v, rx, want, null=False):
    if null and v in (None, MISSING):
        return
    if not isinstance(v, str) or not rx.fullmatch(v):
        _bad(path, v, want)


def s_time(path, v, null=False, rx=TS_RX, fmt=TS, want='a UTC time "YYYY-MM-DD HH:MM:SS"'):
    if null and v in (None, MISSING):
        return
    if isinstance(v, str) and (v, fmt) in _GOOD_TIMES:              # the same times recur thousands of times
        return
    s_rx(path, v, rx, want)
    try:
        datetime.strptime(v, fmt)                   # FORMAT's shape: a real calendar date (and time); no year range
    except ValueError:
        _bad(path, v, want + ', a real calendar date')
    _GOOD_TIMES.add((v, fmt))


def s_list(path, v, n=None, want='a list'):
    if not isinstance(v, list) or (n is not None and len(v) != n):
        _bad(path, v, want)
    return v


def s_dict(path, v, keys=()):
    if not isinstance(v, dict):
        _bad(path, v, 'an object')
    for k in keys:
        if k not in v:
            _bad('%s.%s' % (path, k), MISSING, 'it is there')
    return v


def s_codes(path, v):
    for j, x in enumerate(s_list(path, v, want='a list of codes')):
        s_str('%s[%d]' % (path, j), x)


def s_named(path, v, names, checks):
    """a fixed-length list FORMAT names element by element ([partner, way, cents, ...])"""
    s_list(path, v, len(names), '[%s]' % ', '.join(names))
    for x, name, chk in zip(v, names, checks):
        chk('%s.%s' % (path, name), x)


SUMMARY_SHAPE = {                                       # FORMAT summary: whole numbers, booleans, texts
    'week': s_int, 'month': lambda p, v: s_rx(p, v, MONTH_RX, '"YYYY-MM"'), 'month_end': s_bool,
    'sales_hundredth_cents': s_int, 'points': s_int, 'customer_points': s_int, 'never_cut_cents': s_int,
    'cuttable_cents': s_int, 'before_cut_cents': s_int, 'paid_cents': s_int, 'cut': s_bool,
    'factor': lambda p, v: s_str(p, v, null=True),
    # FORMAT summary: sales is dollars as text "d.cc" (sales_hundredth_cents cut to whole cents); anything else, a JSON
    # number included (kept as text, never read through float), is a file that cannot be read
    'sales': lambda p, v: s_rx(p, v, D2_RX, 'dollars as text "d.cc" (sales_hundredth_cents cut to whole cents)'),
}


def shape_input(p, inp):
    """FORMAT "input": close_at, partners, country, orders, pending"""
    s_dict(p, inp, ('close_at', 'partners', 'country', 'orders', 'pending'))
    s_time(p + '.close_at', inp['close_at'])
    for j, x in enumerate(s_list(p + '.partners', inp['partners'])):
        q = '%s.partners[%d]' % (p, j)
        s_dict(q, x, ('id',))                           # FORMAT "A partner who joins": keys can be missing = null
        g = lambda k: x.get(k, MISSING)
        s_str(q + '.id', x['id'])
        for k in ('enroller', 'parent', 'bought_before_ref', 'first_site_pack_ref'):
            s_str(q + '.' + k, g(k), null=True)
        if g('side') not in (None, MISSING, 'left', 'right'):
            _bad(q + '.side', g('side'), '"left", "right" or null')
        s_bool(q + '.country_on', g('country_on'))     # FORMAT: true or false, no null meaning given
        for k in ('bought_before', 'first_site_pack_next'):
            s_bool(q + '.' + k, g(k), null=True)
        for k in ('signup_at', 'hold_from', 'first_site_pack_at'):
            s_time(q + '.' + k, g(k), null=True)
        s_int(q + '.title', g('title'), 0, 8, null=True)  # FORMAT "Rules": rank numbers run 0 to 8
    for w, v in s_dict(p + '.country', inp['country']).items():
        s_bool('%s.country.%s' % (p, w), v)
    for j, o in enumerate(s_list(p + '.orders', inp['orders'])):
        q = '%s.orders[%d]' % (p, j)
        s_dict(q, o, ('ref', 'kind', 'buyer', 'price', 'points', 'paid_at'))
        for k in ('ref', 'kind', 'buyer'):
            s_str(q + '.' + k, o[k])
        s_str(q + '.customer', o.get('customer'), null=True)
        s_rx(q + '.price', o['price'], D2_RX, 'dollars as text "d.cc"')
        s_rx(q + '.points', o['points'], UP2_RX, 'points as text, at most 2 decimals "n.nn"')
        s_rx(q + '.sold_points', o.get('sold_points'), UP2_RX, 'points as text, at most 2 decimals', null=True)
        s_time(q + '.paid_at', o['paid_at'])
        s_time(q + '.activated_at', o.get('activated_at'), null=True)
    for w, t in s_dict(p + '.pending', inp['pending']).items():
        s_time('%s.pending.%s' % (p, w), t)


def shape_revision(p, rv, standing):
    """FORMAT "A week" (standing) and "earlier" (an earlier revision)"""
    keys = ['revision', 'reason', 'read_up_to', 'input', 'lines', 'summary', 'skipped', 'notes']
    keys += ['close_at', 'after', 'earlier', 'corrections'] if standing else ['stands_on']
    s_dict(p, rv, keys)
    if standing:
        s_time(p + '.close_at', rv['close_at'])
    s_int(p + '.revision', rv['revision'], 1)
    s_str(p + '.reason', rv['reason'])
    s_time(p + '.read_up_to', rv['read_up_to'])
    s_int(p + '.notes', rv['notes'], 0)
    if not standing:
        so = rv['stands_on']
        if not (so is None or so == 'start' or is_int(so)):
            _bad(p + '.stands_on', so, '"start", a revision number or null')
        if 'start_customers_seen' in rv:
            s_codes(p + '.start_customers_seen', rv['start_customers_seen'])
    shape_input(p + '.input', rv['input'])
    for j, x in enumerate(s_list(p + '.lines', rv['lines'])):
        s_named('%s.lines[%d]' % (p, j), x, ('partner', 'way', 'cents', 'before_cut_cents', 'note'),
                (s_str, s_str, s_int, s_int, s_str))
    sm = s_dict(p + '.summary', rv['summary'])
    for k, chk in SUMMARY_SHAPE.items():                # missing or extra keys: differences (compare_week, M2)
        if k in sm:
            chk('%s.summary.%s' % (p, k), sm[k])
    for j, s in enumerate(s_list(p + '.skipped', rv['skipped'])):
        q = '%s.skipped[%d]' % (p, j)
        s_dict(q, s, ('ref', 'why'))
        s_str(q + '.ref', s['ref'])
        s_str(q + '.why', s['why'])


def _map(p, v, each):
    for k, x in s_dict(p, v).items():
        each('%s.%s' % (p, k), x)


def _list_of(each, names=None):
    def chk(p, v):
        for j, x in enumerate(s_list(p, v)):
            if names:
                s_named('%s[%d]' % (p, j), x, names, each)
            else:
                each('%s[%d]' % (p, j), x)
    return chk


AFTER_SHAPE = {                                         # FORMAT "After a close": whole numbers, codes, times
    'bought': s_codes, 'country_off': s_codes, 'customers_seen': s_codes,
    'superstar_from': lambda p, v: _map(p, v, s_str),
    'hold_until': lambda p, v: _map(p, v, s_time),
    'second_half_month': lambda p, v: _map(p, v, lambda q, x: s_rx(q, x, MONTH_RX, '"YYYY-MM"')),
    'enrolled_bought': lambda p, v: _map(p, v, lambda q, x: _map(q, x, s_int)),
    'own': lambda p, v: _map(p, v, lambda q, x: _map(q, x, s_int)),
    'owed': lambda p, v: _map(p, v, lambda q, x: _map(q, x, s_int)),
    'carry': lambda p, v: _map(p, v, lambda q, x: _map(q, x, _list_of((s_str, s_int, s_int),
                                                                       names=('close', 'pay', 'full')))),
    'held': lambda p, v: _map(p, v, _list_of((s_int, s_str), names=('cents', 'order'))),
    'held_mentorship': lambda p, v: _map(p, v, _list_of((s_int, s_str), names=('cents', 'order'))),
    'month_customer_points': lambda p, v: _map(p, v, s_int),
    'month_customer_bonus_paid': lambda p, v: _map(p, v, s_int),
    'reached': lambda p, v: _map(p, v, s_int),
    'title': lambda p, v: _map(p, v, s_int),
    'month_levels': lambda p, v: _map(p, v, _list_of(s_int)),
    'lifestyle_paid': lambda p, v: _map(p, v, s_int),
}


def shape_record(p, r):
    """FORMAT "Order records" """
    s_dict(p, r, ('ref', 'paid_at', 'subtotal', 'sales_rate', 'refunds', 'lines'))
    s_str(p + '.ref', r['ref'])
    s_time(p + '.paid_at', r['paid_at'])
    for k in ('delivered_at', 'shipped_at', 'proof_applied'):
        s_time(p + '.' + k, r.get(k, MISSING), null=True)
    s_time(p + '.smartship_due', r.get('smartship_due', MISSING), null=True, rx=DAY_RX, fmt='%Y-%m-%d',
           want='a day "YYYY-MM-DD" or null')
    s_rx(p + '.subtotal', r['subtotal'], D2_RX, 'text with 2 decimals')
    s_rx(p + '.sales_rate', r['sales_rate'], DEC_RX, 'currency units per dollar as decimal text')
    for j, x in enumerate(s_list(p + '.refunds', r['refunds'])):
        q = '%s.refunds[%d]' % (p, j)
        s_named(q, x, ('kind', 'amount', 'created_at'),
                (lambda a, v: v in ('refund_full', 'refund_partial') or _bad(a, v, '"refund_full" or "refund_partial"'),
                 lambda a, v: s_rx(a, v, DEC_RX, 'an amount as decimal text'), s_time))
    for j, x in enumerate(s_list(p + '.lines', r['lines'])):
        s_named('%s.lines[%d]' % (p, j), x, ('is_pack', 'line_points', 'line_sales'),
                (s_bool, lambda a, v: s_rx(a, v, UP4_RX, 'points as text, up to 4 decimals'),
                 lambda a, v: s_rx(a, v, DEC_RX, 'sales as decimal text')))


def check_shape(doc):
    """M1 / M4: every part of the file FORMAT describes has the shape FORMAT gives it, or ShapeError (cannot be read).
    Checks types and FORMAT's text patterns only. A time is checked for FORMAT's shape alone: "YYYY-MM-DD HH:MM:SS"
    ("YYYY-MM-DD" for smartship_due) naming a real calendar date and time, with no range of years (a time the date
    arithmetic later carries past the calendar is reported there, naming its field: TimeOverflow). Whole numbers are
    range-checked only outside lines, summary, after, corrections and checks (closes and notes from 0, revision from 1,
    a joining title 0 to 8); of those five no figure is read here, and nothing in "after" can make the loaded file
    unreadable except a wrong shape or type (a whole number of any length is a whole number: the run reads every digit,
    sys.set_int_max_str_digits(0); what stops a file loading at all, not JSON or nested past the JSON reader, is
    reported by load's caller before this check)."""
    s_time('first_close', doc.get('first_close', MISSING))
    s_time('last_close', doc.get('last_close', MISSING), null=True)
    s_int('closes', doc.get('closes', MISSING), 0)
    s_time('read_up_to', doc.get('read_up_to', MISSING), null=True)
    st = s_dict('start', doc.get('start', MISSING), ('customers_seen',))
    s_codes('start.customers_seen', st['customers_seen'])
    for j, r in enumerate(s_list('order_records', doc.get('order_records', MISSING))):
        shape_record('order_records[%d]' % j, r)
    for i, wk in enumerate(s_list('weeks', doc.get('weeks', MISSING))):
        p = 'weeks[%d]' % i
        shape_revision(p, wk, True)
        for j, e in enumerate(s_list(p + '.earlier', wk['earlier'])):
            shape_revision('%s.earlier[%d]' % (p, j), e, False)
        for j, c in enumerate(s_list(p + '.corrections', wk['corrections'])):
            s_named('%s.corrections[%d]' % (p, j), c,
                    ('from_revision', 'to_revision', 'partner', 'way', 'cents', 'pay_close'),
                    (s_int, s_int, s_str, s_str, s_int, lambda a, v: s_str(a, v, null=True)))
        a = s_dict(p + '.after', wk['after'])
        for k, chk in AFTER_SHAPE.items():              # missing or extra keys: differences (compare_after)
            if k in a:
                chk('%s.after.%s' % (p, k), a[k])
    ch = s_dict('checks', doc.get('checks', MISSING), ('orders', 'problems'))
    co = s_dict('checks.orders', ch['orders'], CHECK_ORDER_KEYS)
    for k in CHECK_ORDER_KEYS:
        s_int('checks.orders.' + k, co[k])              # a type only: the figure is read in the file checks
    s_list('checks.problems', ch['problems'])


def _no_constant(name):
    raise ValueError('%s is not JSON' % name)            # NaN / Infinity: not a JSON number


# ---------------------------------------------------------------------------------------------------------------------
def load(path):
    with open(path, 'rb') as fh:
        raw = fh.read()
    text = gzip.decompress(raw) if raw[:2] == b'\x1f\x8b' else raw
    doc = json.loads(text.decode('utf-8'), parse_constant=_no_constant, parse_float=JNum)   # never through float
    return doc, hashlib.sha256(text).hexdigest()


def prob(text):
    return {'kind': 'problem', 'text': text}


def run_file(path):
    rep = {'file': path, 'revisions': [], 'file_diffs': [], 'rules': [], 'ok': True, 'closes': []}
    try:
        return _run_file(path, rep)
    except TimeOverflow as ex:                  # caught where the arithmetic is done, named there, reported here
        for k in ('revisions', 'file_diffs', 'rules', 'closes'):
            rep[k] = []
        rep.update(error='file cannot be read as FORMAT says: the recount cannot work it out: %s' % ex, ok=False)
        return rep, 2
    except RecursionError as ex:                # never a traceback, whatever the nesting: the file is reported
        for k in ('revisions', 'file_diffs', 'rules', 'closes'):
            rep[k] = []
        rep.update(error='cannot be worked out: a value in %s is nested too deep: %s: %s' % (path, type(ex).__name__, ex),
                   ok=False)
        return rep, 2


def _run_file(path, rep):
    try:
        doc, sha = load(path)
    except RecursionError as ex:                # json's reader stops at a depth of nesting: the file cannot be read
        rep.update(error='cannot read: nested deeper than the JSON reader goes: %s: %s' % (type(ex).__name__, ex),
                   ok=False)
        return rep, 2
    except Exception as ex:                     # unreadable, not gzip/JSON/UTF-8: the file cannot be read
        rep.update(error='cannot read: %s: %s' % (type(ex).__name__, ex), ok=False)
        return rep, 2
    if not isinstance(doc, dict) or doc.get('format') != FORMAT:
        fmt = doc.get('format') if isinstance(doc, dict) else None
        rep.update(error='not format %s (format %s)' % (FORMAT, repr(fmt) if fmt is None or isinstance(fmt, str)
                                                       else jtext(fmt)), ok=False)
        return rep, 2
    rep['sha256'] = sha
    try:
        check_shape(doc)                        # M1 / M4: FORMAT's shape before anything is worked out
    except ShapeError as ex:
        rep.update(error='file cannot be read as FORMAT says: %s' % ex, ok=False)
        return rep, 2
    try:
        first_close = ts(doc['first_close'])
        weeks = doc['weeks']
        records = doc.get('order_records') or []
        assert isinstance(weeks, list) and all(isinstance(w, dict) for w in weeks)
        for i, wk in enumerate(weeks):
            ts(wk['close_at'])
        # a time past the calendar's ends raises TimeOverflow naming its field (run_file reports it, exit 2)
        first_open = shift(first_close, -WEEK, 'first_close', doc['first_close'])
        rec_t = []
        for at, r in enumerate(records):
            rec_t.append(counted_time(r, first_open, 'order_records[%d]' % at))
    except (KeyError, ValueError, TypeError, AssertionError) as ex:
        rep.update(error='file cannot be read as FORMAT says: %r' % (ex,), ok=False)
        return rep, 2
    fd = rep['file_diffs']
    if doc.get('family') != PLAN['plan_family']:
        fd.append(prob('family %r, plan is %r' % (doc.get('family'), PLAN['plan_family'])))
    rep['rules'] = check_rules(doc.get('rules'))                              # C1
    if len(weeks) != doc.get('closes'):
        fd.append(prob('closes says %r, %d weeks follow' % (doc.get('closes'), len(weeks))))
    last_s = weeks[-1].get('close_at') if weeks else None
    if doc.get('last_close') != last_s:                                       # FORMAT "The file": last_close
        fd.append(prob('last_close %r, the last week closes %r' % (doc.get('last_close'), last_s)))

    # records by the week of the time they count at (J2, J3)
    probe = Engine(first_close, [])
    rec_by_week = defaultdict(list)
    rec_refs = {}
    for ri, (r, t) in enumerate(zip(records, rec_t)):
        rec_by_week[probe.week_index(t)].append((t, ri, r))
        if r.get('ref') in rec_refs:
            fd.append(prob('order record %s appears twice' % r.get('ref')))
        rec_refs[r.get('ref')] = ri

    start_seen = (doc.get('start') or {}).get('customers_seen') or []
    prev_states = None                      # revision -> Engine after it, for the close before
    latest_rut = None
    week_refs = []                          # per standing week: refs counted or listed (C7)
    total_revs = 0
    for i, wk in enumerate(weeks, 1):
        close_s = wk['close_at']
        close = ts(close_s)
        cl = {'close_at': close_s, 'ok': True, 'month_end': None}
        rep['closes'].append(cl)
        wprob = []
        if close != shift(first_close, (i - 1) * WEEK, 'first_close', doc['first_close']):   # FORMAT "weeks": none missing
            wprob.append(prob('close %s is not week %d after first_close' % (close_s, i)))
        if close.weekday() != 0 or close.strftime('%H:%M:%S') != PLAN['close_time_utc']:   # F1
            wprob.append(prob('close %s is not a Monday %s UTC' % (close_s, PLAN['close_time_utc'])))
        earlier = wk.get('earlier') or []
        n = wk.get('revision')
        revs = {}
        for e in earlier:
            revs[e.get('revision')] = e
        revs[n] = wk
        if sorted(revs) != list(range(1, len(earlier) + 2)) or [e.get('revision') for e in earlier] != \
                list(range(1, len(earlier) + 1)):
            wprob.append(prob('revisions %r and standing %r are not 1..n in order (FORMAT "A week": earlier, '
                              'revision 1 first)' % ([e.get('revision') for e in earlier], n)))
        cur_states = {}
        mine_lines = {}
        rev_reports = []
        # earlier revisions first (each from a copy of the state it stood on), then the standing one (C2)
        order_of_work = [(e, False) for e in earlier] + [(wk, True)]
        for rv, standing in order_of_work:
            rno = rv.get('revision')
            rr = {'close_at': close_s, 'revision': rno, 'standing': standing, 'diffs': [],
                  'stands_on': 'start' if (standing and i == 1) else (None if standing else rv.get('stands_on'))}
            rev_reports.append(rr)
            # --- the state it stands on (FORMAT stands_on)
            base = None
            if standing:
                if i == 1:
                    base = Engine(first_close, start_seen)
                else:
                    std_prev = weeks[i - 2].get('revision')
                    rr['stands_on'] = std_prev
                    # earlier revisions of this close have already copied what they need, so the standing one runs
                    # on the standing state of the close before itself
                    base = prev_states.get(std_prev) if prev_states else None
            else:
                so = rv.get('stands_on')
                if i == 1:
                    if so == 'start' and isinstance(rv.get('start_customers_seen'), list):
                        base = Engine(first_close, rv['start_customers_seen'])
                elif isinstance(so, int) and not isinstance(so, bool) and prev_states and so in prev_states:
                    base = prev_states[so].clone()
            if base is None:
                why = ('stands on %r, which %s' % (rr['stands_on'],
                       'is null: the shop no longer keeps it' if rr['stands_on'] is None and not standing else
                       'cannot be worked out or does not exist'))
                rr['diffs'].append({'kind': 'not worked out', 'text': 'revision %r %s (FORMAT stands_on)' % (rno, why)})
                rr['worked_out'] = False
                continue
            eng = base
            inp = rv.get('input') or {}
            rprob = []
            if inp.get('close_at') not in (None, close_s):
                rprob.append(prob('input close_at %s differs from the week' % inp.get('close_at')))
            rprob += [prob(x) for x in check_read_up_to(rv, inp, close)]
            rut = rv.get('read_up_to')
            if standing and isinstance(rut, str) and (latest_rut is None or rut > latest_rut):
                latest_rut = rut
            # --- C6: judge the standing week's orders before the week changes the state (J8 uses it)
            jd = []
            if standing:
                try:
                    rut_t = ts(rut)
                    bought0 = set(eng.bought) | {p.get('id') for p in inp.get('partners') or [] if p.get('bought_before')}
                    j_orders, j_skipped, j_prob = judge_week(rec_by_week.get(i, []), rut_t, inp.get('orders') or [],
                                                             wk.get('skipped') or [], bought0)
                    jd = compare_judging(j_orders, j_skipped, inp.get('orders') or [], wk.get('skipped') or [])
                    rprob += [prob('judging: ' + x) for x in j_prob]
                except TimeOverflow as ex:
                    raise TimeOverflow('weeks[%d] (close %s) judging the orders: %s' % (i - 1, close_s, ex)) from None
                except (KeyError, ValueError, TypeError, IndexError, ZeroDivisionError, OverflowError) as ex:
                    jd = [{'kind': 'judging', 'field': 'records', 'ref': None, 'shop': None,
                           'recount': 'cannot judge: %r' % (ex,)}]
            try:
                lines, summary, probs = eng.run_week(inp, close, i)              # C2: from the file alone
            except TimeOverflow as ex:
                raise TimeOverflow('weeks[%d]%s (close %s) revision %r: %s'
                                   % (i - 1, '' if standing else '.earlier', close_s, rno, ex)) from None
            except (AttributeError, KeyError, TypeError, ValueError, OverflowError) as ex:
                rep.update(error='week %s revision %r: input cannot be worked out: %r' % (close_s, rno, ex), ok=False)
                return rep, 2
            total_revs += 1
            rr['worked_out'] = True
            rprob += [prob(x) for x in probs]
            mine_lines[rno] = lines
            cur_states[rno] = eng
            diffs = compare_week(lines, summary, rv)                            # C3 (reads the shop's lines now)
            if standing:
                cl['month_end'] = summary['month_end']
                diffs += compare_after(eng.after(i), wk.get('after'))           # C4
                diffs += jd                                                     # C6
            rr['diffs'] = rprob + diffs
            rr['paid_cents'] = summary['paid_cents']
            rr['shop_paid_cents'] = (rv.get('summary') or {}).get('paid_cents')
        # C5: corrections
        if len(revs) == len(earlier) + 1 and sorted(revs) == list(range(1, len(revs) + 1)):
            cd = check_corrections(wk, revs, mine_lines)
        else:
            cd = []
        rev_reports[-1]['diffs'] = wprob + rev_reports[-1]['diffs'] + cd
        refs = set(o.get('ref') for o in (wk.get('input') or {}).get('orders') or []) | \
            set(s.get('ref') for s in wk.get('skipped') or [])
        week_refs.append(refs)
        rep['revisions'] += rev_reports
        prev_states = cur_states

    # C7: order coverage
    last_close = ts(last_s) if last_s else None
    where = defaultdict(list)
    for i, refs in enumerate(week_refs, 1):
        for r in refs:
            where[r].append(i)
    std = {i: next(rr for rr in rep['revisions'] if rr['close_at'] == weeks[i - 1]['close_at'] and rr['standing'])
           for i in range(1, len(weeks) + 1)}
    for r, ws in sorted(where.items(), key=lambda x: str(x[0])):
        if len(ws) > 1:
            for i in ws:
                std[i]['diffs'].append({'kind': 'coverage', 'text': 'order %s is in %d standing weeks (%s)'
                                        % (r, len(ws), ', '.join(weeks[j - 1]['close_at'] for j in ws))})
        if r not in rec_refs:
            for i in ws:
                std[i]['diffs'].append({'kind': 'coverage', 'text': 'order %s is counted or listed but has no order '
                                                                    'record' % r})
    later = missing = 0
    for ri, (r, t) in enumerate(zip(records, rec_t)):
        if r.get('ref') in where:
            continue
        if last_close is not None and ts(r['paid_at']) < last_close:
            missing += 1
            k = probe.week_index(t)
            msg = {'kind': 'coverage', 'text': 'order record %s paid %s (counts at %s) is in no standing week'
                   % (r.get('ref'), r['paid_at'], t.strftime(TS))}
            (std[k]['diffs'] if k in std else fd).append(msg)
        else:
            later += 1
    if doc.get('read_up_to') != latest_rut:                                  # FORMAT "The file": read_up_to
        fd.append(prob('read_up_to %r, the latest standing read_up_to is %r' % (doc.get('read_up_to'), latest_rut)))
    chk = doc.get('checks') or {}
    rep['shop_checks'] = chk
    if chk.get('problems'):                                                     # C8
        fd.append(prob('checks.problems is not empty: %s' % jtext(chk.get('problems'))[:2000]))
    so = chk.get('orders') or {}
    mine_counts = {'paid': len(records), 'in_weeks': len(set(where) & set(rec_refs)), 'later': later,
                   'missing': missing, 'in_weeks_only': len(set(where) - set(rec_refs))}
    rep['recount_checks_orders'] = mine_counts
    # FORMAT "The file" checks.orders: in_weeks, missing and in_weeks_only are fixed by the records and the weeks, so
    # they are repeated exactly. paid and later have no end (they can include orders paid after the last order record),
    # so the records allow only: later at least the recount's, and paid - later (the orders paid before the last close)
    # exactly the recount's. "The recount repeats what the records allow and reports these as given."
    if not isinstance(so, dict):
        fd.append(prob('checks.orders is not an object: %r' % (so,)))
    else:
        for k in ('in_weeks', 'missing', 'in_weeks_only'):
            if so.get(k) != mine_counts[k]:
                fd.append(prob('checks.orders.%s %r, the recount counts %d' % (k, so.get(k), mine_counts[k])))
        sp, sl = so.get('paid'), so.get('later')
        if not (isinstance(sp, int) and isinstance(sl, int)):
            fd.append(prob('checks.orders paid %r / later %r are not counts' % (sp, sl)))
        else:
            if sl < later:
                fd.append(prob('checks.orders.later %d, the records alone hold %d orders paid at or after the last '
                               'close' % (sl, later)))
            if sp - sl != mine_counts['paid'] - later:
                fd.append(prob('checks.orders paid - later = %d, the records hold %d orders paid before the last close'
                               % (sp - sl, mine_counts['paid'] - later)))

    # per close: every check agrees
    for cl in rep['closes']:
        cl['ok'] = all(not rr['diffs'] for rr in rep['revisions'] if rr['close_at'] == cl['close_at'])
    rep['weeks_worked'] = len(weeks)
    rep['revisions_worked'] = total_revs
    rep['differences'] = len(rep['rules']) + len(fd) + sum(len(rr['diffs']) for rr in rep['revisions'])
    rep['ok'] = rep['differences'] == 0
    rep['gate'] = gate(rep)
    return rep, 0 if rep['ok'] else 1


def gate(rep):
    """FORMAT "What the recount checks": MET when the closes up to the last one that agree in every check number at
    least 5 and include a month end."""
    if rep['rules'] or rep['file_diffs']:
        return 'NOT MET (%s)' % ('the rules differ from the plan text' if rep['rules'] else
                                 'file checks differ: %d' % len(rep['file_diffs']))
    run = []
    for cl in reversed(rep['closes']):
        if not cl['ok']:
            break
        run.append(cl)
    run.reverse()
    if not run:
        return 'NOT MET (the last close %s does not agree)' % (rep['closes'][-1]['close_at'] if rep['closes'] else '-')
    ends = [cl['close_at'] for cl in run if cl['month_end']]
    if len(run) < 5:
        return 'NOT MET (only %d close%s in a row agree up to the last, %s to %s)' % (
            len(run), '' if len(run) == 1 else 's', run[0]['close_at'], run[-1]['close_at'])
    if not ends:
        return 'NOT MET (%d closes in a row agree, %s to %s, but none is a month end)' % (
            len(run), run[0]['close_at'], run[-1]['close_at'])
    return 'MET (%s to %s: %d closes in a row agree, month end %s)' % (run[0]['close_at'], run[-1]['close_at'],
                                                                        len(run), ends[-1])


def file_text(f, rep):
    """the text report of one file that was worked out, as lines"""
    out = ['%s  sha256 %s' % (f, rep['sha256'])]
    for r in rep['rules']:
        out.append('  RULES %s' % r)
    for d in rep['file_diffs']:
        out.append('  FILE %s' % describe(d))
    for rr in rep['revisions']:
        tag = 'standing' if rr['standing'] else 'earlier on %s' % rr['stands_on']
        if not rr['diffs']:
            out.append('  %s r%s %s OK paid %s' % (rr['close_at'], rr['revision'], tag, rr.get('paid_cents')))
        else:
            ds = [describe(d) for d in rr['diffs'] if d['kind'] != 'total']
            if not ds:
                ds = [describe(d) for d in rr['diffs']]
            out.append('  %s r%s %s DIFFERS (%d): %s' % (rr['close_at'], rr['revision'], tag, len(rr['diffs']),
                                                         ' | '.join(ds)))
    out.append('  SHOP CHECKS (as given): %s; recount counts %s' % (jtext(rep.get('shop_checks'), sort_keys=True),
                                                                  json.dumps(rep.get('recount_checks_orders'),
                                                                             sort_keys=True)))
    out.append('GATE %s: %s' % (f, rep['gate']))
    return out


def main(argv):
    if hasattr(sys, 'set_int_max_str_digits'):
        sys.set_int_max_str_digits(0)           # a whole number of any length is read and shown, judged as any figure
    as_json = '--json' in argv
    files = [a for a in argv if a != '--json']
    if not files:
        print(__doc__.strip().splitlines()[2])
        return 2
    code = 0
    reports = []
    tw = tr = td = 0
    for f in files:
        try:
            rep, c = run_file(f)
        except Exception as ex:                 # M1: never a traceback; whatever else breaks, the file is not read
            rep, c = {'file': f, 'ok': False,
                      'error': 'cannot be worked out: %s: %s' % (type(ex).__name__, ex)}, 2
        reports.append(rep)
        code = max(code, c)
        if 'error' in rep:
            td += 1
            if not as_json:
                print('%s: ERROR %s' % (f, rep['error']))
                print('GATE %s: NOT MET (the file cannot be read: %s)' % (f, rep['error']))
            continue
        tw += rep['weeks_worked']
        tr += rep['revisions_worked']
        td += rep['differences']
        if as_json:
            continue
        try:
            out = file_text(f, rep)             # built whole first, so a file is printed in full or reported
        except RecursionError as ex:            # never a traceback, whatever the nesting
            code = 2
            out = ['%s: ERROR cannot be printed: a value in it is nested too deep: %s: %s' % (f, type(ex).__name__, ex),
                   'GATE %s: NOT MET (the file cannot be printed)' % f]
        print('\n'.join(out))
    if as_json:
        # jdump: a JNum from the file is written as its exact number text, not a string
        print(jdump({'files': reports, 'exit': code,
                     'total': {'files': len(files), 'weeks': tw, 'revisions': tr, 'differences': td}},
                    indent=1, default=str))
    else:
        print('TOTAL files=%d weeks=%d revisions=%d differences=%d' % (len(files), tw, tr, td))
    return code


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
