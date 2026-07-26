<template>
  <div>
    <h1>Products</h1>
    <div v-if="loading" class="text-center">
      <b-spinner label="Loading..."></b-spinner>
    </div>
    <b-alert v-if="error" variant="danger" show>{{ error }}</b-alert>
    <div v-if="!loading && !error">
      <b-table
        striped
        hover
        :items="products"
        :fields="fields"
        :per-page="perPage"
        :current-page="currentPage"
      >
        <template #cell(image)="data">
          <b-img
            :src="data.item.primary_image.thumbnail_url"
            alt="Product Image"
            width="100"
          ></b-img>
        </template>
        <template #cell(actions)="data">
          <b-button
            :href="data.item.custom_url"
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
  name: 'Products',
  data() {
    return {
      products: [],
      loading: true,
      error: null,
      fields: [
        { key: 'image', label: 'Image' },
        { key: 'name', label: 'Name' },
        { key: 'price', label: 'Price' },
        { key: 'sku', label: 'SKU' },
        { key: 'actions', label: 'Actions' },
      ],
      currentPage: 1,
      perPage: 10,
    };
  },

  computed: {
    rows() {
      return this.products.length;
    },
  },

  mounted() {
    axios
      .get('/api/products')
      .then((response) => {
        this.products = response.data;
      })
      .catch((error) => {
        this.error = 'Error fetching products: ' + error.message;
      })
      .finally(() => {
        this.loading = false;
      });
  },
};
</script>
