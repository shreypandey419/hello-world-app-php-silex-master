<template>
  <div>
    <h1>Orders</h1>
    <div v-if="loading" class="text-center">
      <b-spinner label="Loading..."></b-spinner>
    </div>
    <b-alert v-if="error" variant="danger" show>{{ error }}</b-alert>
    <div v-if="!loading && !error">
      <b-table
        striped
        hover
        :items="orders"
        :fields="fields"
        :per-page="perPage"
        :current-page="currentPage"
      >
        <template #cell(actions)="data">
          <b-button
            :href="data.item.view_url"
            target="_blank"
            variant="primary"
            >View</b-button
          >
        </template>
      </b-table>
      <b-pagination
        v-model="currentPage"
        :total-rows="rows"
        :per-page="perPage"
        aria-controls="my-table"
      ></b-pagination>
    </div>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'Orders',
  data() {
    return {
      orders: [],
      loading: true,
      error: null,
      fields: [
        { key: 'id', label: 'ID' },
        { key: 'customer_id', label: 'Customer ID' },
        { key: 'status', label: 'Status' },
        { key: 'total_inc_tax', label: 'Total' },
        { key: 'date_created', label: 'Date' },
        { key: 'actions', label: 'Actions' },
      ],
      currentPage: 1,
      perPage: 10,
    };
  },

  computed: {
    rows() {
      return this.orders.length;
    },
  },

  mounted() {
    axios
      .get('/api/orders')
      .then((response) => {
        this.orders = response.data;
      })
      .catch((error) => {
        this.error = 'Error fetching orders: ' + error.message;
      })
      .finally(() => {
        this.loading = false;
      });
  },
};
</script>
