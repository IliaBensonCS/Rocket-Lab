<template>
    <div>
        <p v-if="successMessage">{{ successMessage }}</p>
        <div v-if="errors.length" style="color: red;">
            <p v-for="(err, idx) in errors" :key="idx">{{ err }}</p>
        </div>

        <!-- VIEW SINGLE RECORD PANEL -->
        <div v-if="mode === 'view' && activeRecord">
            <h2>Telemetry Record #{{ activeRecord.id }}</h2>
            <table>
                <tbody>
                    <tr><th>ID</th><td>{{ activeRecord.id }}</td></tr>
                    <tr><th>Satellite ID</th><td>{{ activeRecord.satelliteId }}</td></tr>
                    <tr><th>Altitude</th><td>{{ Number(activeRecord.altitude).toFixed(2) }}</td></tr>
                    <tr><th>Velocity</th><td>{{ Number(activeRecord.velocity).toFixed(2) }}</td></tr>
                    <tr><th>Status</th><td>{{ activeRecord.status }}</td></tr>
                    <tr><th>Recorded At</th><td>{{ activeRecord.recorded_at }}</td></tr>
                </tbody>
            </table>
            <p>
                <a href="#" @click.prevent="closePanel">Back to List</a>
            </p>
        </div>

        <!-- ADD RECORD PANEL -->
        <div v-else-if="mode === 'create'">
            <h2>Add Telemetry Record</h2>
            <form @submit.prevent="submitForm">
                <p>
                    <label>Satellite ID:<br />
                        <input type="text" v-model.trim="form.satelliteId" required />
                    </label>
                </p>
                <p>
                    <label>Altitude:<br />
                        <input type="number" step="any" v-model.number="form.altitude" required />
                    </label>
                </p>
                <p>
                    <label>Velocity:<br />
                        <input type="number" step="any" v-model.number="form.velocity" required />
                    </label>
                </p>
                <p>
                    <label>Status:<br />
                        <select v-model="form.status" required>
                            <option value="nominal">Nominal</option>
                            <option value="warning">Warning</option>
                            <option value="critical">Critical</option>
                        </select>
                    </label>
                </p>
                <p>
                    <label>Recorded At (UTC — YYYY-MM-DDTHH:MM:SS):</label><br />
                    <input type="number" v-model.number="form.year" min="1970" max="2099" placeholder="YYYY" style="width: 65px;" required /> -
                    <input type="number" v-model.number="form.month" min="1" max="12" placeholder="MM" style="width: 45px;" required /> -
                    <input type="number" v-model.number="form.day" min="1" max="31" placeholder="DD" style="width: 45px;" required /> T
                    <input type="number" v-model.number="form.hour" min="0" max="23" placeholder="HH" style="width: 45px;" required /> :
                    <input type="number" v-model.number="form.minute" min="0" max="59" placeholder="MM" style="width: 45px;" required /> :
                    <input type="number" v-model.number="form.second" min="0" max="59" placeholder="SS" style="width: 45px;" required /> Z
                </p>
                <p>
                    <button type="submit" :disabled="submitting">Create</button>
                    <a href="#" @click.prevent="closePanel" style="margin-left: 10px;">Cancel</a>
                </p>
            </form>
        </div>

        <!-- MAIN INDEX VIEW -->
        <div v-else>
            <div>
                <form @submit.prevent="applyFilters">
                    <input
                        type="text"
                        v-model.trim="filters.satelliteId"
                        placeholder="Filter Satellite ID..."
                    />

                    <select v-model="filters.status">
                        <option value="">All Statuses</option>
                        <option value="nominal">Nominal</option>
                        <option value="warning">Warning</option>
                        <option value="critical">Critical</option>
                    </select>

                    <button type="submit">Filter</button>
                    <a href="#" @click.prevent="resetFilters" style="margin-left: 8px;">Reset</a>
                </form>

                <p><a href="#" @click.prevent="openCreate">+ Add Record</a></p>
            </div>

            <table>
                <thead>
                    <tr>
                        <th v-for="col in columns" :key="col.key">
                            <a href="#" @click.prevent="toggleSort(col.key)">
                                {{ col.label }}
                                <span v-if="sortBy === col.key">{{ direction === 'asc' ? '↑' : '↓' }}</span>
                            </a>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="loading">
                        <td colspan="6" style="text-align: center; padding: 16px;">
                            <span class="spinner" aria-label="Loading"></span>
                        </td>
                    </tr>
                    <tr v-else-if="records.length === 0">
                        <td colspan="6">No records found.</td>
                    </tr>
                    <tr v-else v-for="record in records" :key="record.id">
                        <td>{{ record.satelliteId }}</td>
                        <td>{{ Number(record.altitude).toFixed(2) }}</td>
                        <td>{{ Number(record.velocity).toFixed(2) }}</td>
                        <td :class="`status-${record.status.toLowerCase()}`">{{ record.status }}</td>
                        <td>{{ record.recorded_at }}</td>
                        <td>
                            <a href="#" @click.prevent="openView(record.id)">View</a>
                            <button type="button" @click="deleteRecord(record.id)" style="margin-left: 8px;">
                                Delete
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <p>
                <a v-if="hasPrevPage" href="#" @click.prevent="fetchRecords(currentPage - 1)">&laquo; Previous</a>
                <span v-else>&laquo; Previous</span>

                | Page {{ currentPage }}<template v-if="lastPage"> of {{ lastPage }}</template> |

                <a v-if="hasNextPage" href="#" @click.prevent="fetchRecords(currentPage + 1)">Next &raquo;</a>
                <span v-else>Next &raquo;</span>
            </p>
        </div>
    </div>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';

const columns = [
    { key: 'satelliteId', label: 'Satellite ID' },
    { key: 'altitude', label: 'Altitude' },
    { key: 'velocity', label: 'Velocity' },
    { key: 'status', label: 'Status' },
    { key: 'recorded_at', label: 'Recorded At' },
];

const mode = ref('list'); // 'list' | 'view' | 'create'
const records = ref([]);
const activeRecord = ref(null);
const currentPage = ref(1);
const lastPage = ref(null);
const hasPrevPage = ref(false);
const hasNextPage = ref(false);
const loading = ref(false);
const submitting = ref(false);
const successMessage = ref('');
const errors = ref([]);

const filters = ref({ satelliteId: '', status: '' });
const sortBy = ref('recorded_at');
const direction = ref('desc');

const emptyForm = () => {
    const now = new Date();
    return {
        satelliteId: '',
        altitude: '',
        velocity: '',
        status: 'nominal',
        year: now.getUTCFullYear(),
        month: now.getUTCMonth() + 1,
        day: now.getUTCDate(),
        hour: now.getUTCHours(),
        minute: now.getUTCMinutes(),
        second: now.getUTCSeconds(),
    };
};
const form = ref(emptyForm());

const clearMessages = () => {
    successMessage.value = '';
    errors.value = [];
};

const extractErrors = (error) => {
    const data = error.response?.data;
    if (data?.errors) return Object.values(data.errors).flat();
    return [data?.message || 'An unexpected error occurred.'];
};

const isValidCalendarDate = (year, month, day) => {
    const date = new Date(Date.UTC(year, month - 1, day));
    return (
        date.getUTCFullYear() === year &&
        date.getUTCMonth() === month - 1 &&
        date.getUTCDate() === day
    );
};

const validateForm = () => {
    const list = [];
    const f = form.value;
    if (!f.satelliteId) list.push('Satellite ID is required.');
    if (!(Number(f.altitude) > 0)) list.push('Altitude must be greater than 0.');
    if (!(Number(f.velocity) > 0)) list.push('Velocity must be greater than 0.');
    if (!['nominal', 'warning', 'critical'].includes(f.status)) {
        list.push('Status must be nominal, warning, or critical.');
    }
    if (!Number.isInteger(f.year) || f.year < 1970 || f.year > 2099) {
        list.push('Year must be between 1970 and 2099.');
    }
    if (!Number.isInteger(f.month) || f.month < 1 || f.month > 12) {
        list.push('Month must be between 1 and 12.');
    }
    if (!Number.isInteger(f.day) || f.day < 1 || f.day > 31) {
        list.push('Day must be between 1 and 31.');
    } else if (!isValidCalendarDate(f.year, f.month, f.day)) {
        list.push('The selected calendar date is invalid (e.g., February 30).');
    }
    if (!Number.isInteger(f.hour) || f.hour < 0 || f.hour > 23) {
        list.push('Hour must be between 0 and 23.');
    }
    if (!Number.isInteger(f.minute) || f.minute < 0 || f.minute > 59) {
        list.push('Minute must be between 0 and 59.');
    }
    if (!Number.isInteger(f.second) || f.second < 0 || f.second > 59) {
        list.push('Second must be between 0 and 59.');
    }
    return list;
};

const fetchRecords = async (page = 1) => {
    loading.value = true;
    try {
        const params = { page, sort: sortBy.value, direction: direction.value };
        if (filters.value.satelliteId) params.satelliteId = filters.value.satelliteId;
        if (filters.value.status) params.status = filters.value.status;

        const response = await axios.get('/api/telemetry', { params });
        const payload = response.data;
        const meta = payload.meta ?? payload;

        records.value = Array.isArray(payload) ? payload : (payload.data ?? []);
        currentPage.value = Number(meta.current_page ?? page);
        lastPage.value = meta.last_page ? Number(meta.last_page) : null;
        hasPrevPage.value = Boolean(meta.prev_page_url) || currentPage.value > 1;
        hasNextPage.value = Boolean(meta.next_page_url) || (lastPage.value !== null && currentPage.value < lastPage.value);
    } catch (error) {
        errors.value = extractErrors(error);
    } finally {
        loading.value = false;
    }
};

const applyFilters = () => {
    clearMessages();
    fetchRecords(1);
};

const resetFilters = () => {
    clearMessages();
    filters.value = { satelliteId: '', status: '' };
    sortBy.value = 'recorded_at';
    direction.value = 'desc';
    fetchRecords(1);
};

const toggleSort = (col) => {
    clearMessages();
    if (sortBy.value === col) {
        direction.value = direction.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortBy.value = col;
        direction.value = 'asc';
    }
    fetchRecords(1);
};

const openView = async (id) => {
    clearMessages();
    try {
        const response = await axios.get(`/api/telemetry/${id}`);
        activeRecord.value = response.data.data ?? response.data;
        mode.value = 'view';
    } catch (error) {
        errors.value = extractErrors(error);
    }
};

const openCreate = () => {
    clearMessages();
    form.value = emptyForm();
    mode.value = 'create';
};

const closePanel = () => {
    clearMessages();
    activeRecord.value = null;
    mode.value = 'list';
};

const submitForm = async () => {
    clearMessages();
    const clientErrors = validateForm();
    if (clientErrors.length) {
        errors.value = clientErrors;
        return;
    }

    submitting.value = true;
    try {
        await axios.post('/api/telemetry', {
            satelliteId: form.value.satelliteId,
            altitude: Number(form.value.altitude),
            velocity: Number(form.value.velocity),
            status: form.value.status,
            year: Number(form.value.year),
            month: Number(form.value.month),
            day: Number(form.value.day),
            hour: Number(form.value.hour),
            minute: Number(form.value.minute),
            second: Number(form.value.second),
        });

        successMessage.value = 'Record created.';
        mode.value = 'list';
        await fetchRecords(1);
    } catch (error) {
        errors.value = extractErrors(error);
    } finally {
        submitting.value = false;
    }
};

const deleteRecord = async (id) => {
    if (!window.confirm('Delete this record?')) return;
    clearMessages();
    try {
        await axios.delete(`/api/telemetry/${id}`);
        successMessage.value = 'Record deleted.';
        await fetchRecords(currentPage.value);
    } catch (error) {
        errors.value = extractErrors(error);
    }
};

onMounted(() => {
    fetchRecords(1);
});
</script>
