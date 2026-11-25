<template>
  <li class="org-li">
    <div class="tn-box" :class="dt.typeClass(node.type)" @click.stop="dt.openEdit(node)">
      <div class="tn-row1">
        <span v-html="dt.icon(dt.typeIcon(node.type), 14)" />
        <span class="tn-name">{{ node.name }}</span>
        <span v-if="node.line" class="tn-line">{{ node.line }}</span>
      </div>
      <div v-if="node.ip_address" class="tn-ip">{{ node.ip_address }}</div>
      <div class="tn-row3">
        <span class="badge" :class="node.status === 'active' ? 'green' : 'red'" style="font-size:10px;padding:1px 5px">
          {{ node.status === 'active' ? 'نشط' : 'معطّل' }}
        </span>
        <button
          v-if="node.ip_address"
          class="icon-btn"
          :class="['tn-ping', dt.pingState(node.id)]"
          @click.stop="dt.doPing(node)"
          :disabled="dt.isPinging(node.id)"
          :title="dt.pingTitle(node.id)"
          v-html="dt.icon(dt.isPinging(node.id) ? 'loader' : 'wifi', 11)"
        />
      </div>
    </div>
    <ul v-if="node._ch && node._ch.length" class="org-ul">
      <OrgNode v-for="c in node._ch" :key="c.id" :node="c" />
    </ul>
  </li>
</template>

<script setup>
import { inject } from 'vue'

defineProps({ node: Object })
const dt = inject('dt')
</script>

<style>
.org-ul {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding-top: 20px;
  margin: 0;
  list-style: none;
  position: relative;
}
.org-root { padding-top: 0 }

.org-ul:not(.org-root)::before {
  content: '';
  position: absolute;
  top: 0; left: 50%;
  transform: translateX(-50%);
  width: 1.5px; height: 20px;
  background: var(--line);
}

.org-li {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0 8px;
  position: relative;
}
.org-li::before,
.org-li::after {
  content: '';
  position: absolute;
  top: 0; width: 50%; height: 20px;
  border-top: 1.5px solid var(--line);
}
.org-li::before { right: 50%; border-right: 1.5px solid var(--line) }
.org-li::after  { left: 50%;  border-left:  1.5px solid var(--line) }
.org-li:only-child::before,
.org-li:only-child::after  { display: none }
.org-li:first-child::before { display: none }
.org-li:last-child::after   { display: none }

.tn-box {
  border: 1.5px solid var(--line);
  border-radius: 10px;
  padding: 8px 12px;
  min-width: 120px;
  max-width: 170px;
  background: var(--surface);
  cursor: pointer;
  text-align: center;
  transition: border-color .15s, box-shadow .15s;
  user-select: none;
  direction: rtl;
}
.tn-box:hover    { border-color: var(--primary); box-shadow: 0 2px 10px #0001 }
.ic-router.tn-box { border-top: 3px solid #2563eb }
.ic-switch.tn-box { border-top: 3px solid #0d9473 }
.ic-ap.tn-box     { border-top: 3px solid #7c3aed }

.tn-row1 { display: flex; align-items: center; justify-content: center; gap: 5px; flex-wrap: wrap }
.tn-name { font-weight: 600; font-size: 13px }
.tn-line {
  background: #2563eb18; color: #2563eb;
  font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 20px;
}
.tn-ip { font-family: monospace; font-size: 11px; color: var(--muted); margin: 2px 0 }
.tn-row3 { display: flex; align-items: center; justify-content: center; gap: 4px; margin-top: 4px }
.tn-ping { color: var(--muted) }
.tn-ping.ping-ok   { color: var(--ok, #16a34a) }
.tn-ping.ping-fail { color: var(--danger, #dc2626) }
</style>
