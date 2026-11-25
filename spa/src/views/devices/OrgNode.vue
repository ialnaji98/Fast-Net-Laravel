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
