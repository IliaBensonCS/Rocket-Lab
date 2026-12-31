// This mocks axios and tests:
// Rendering the table, formatted numbers (550.50), bold/uppercase status CSS classes (status-nominal, status-critical), and pagination
// Loading spinner visibility while fetching
// Filtering (satelliteId and status) and Reset
// Column sorting (↑ / ↓ toggling)
// Viewing a single record (GET /api/telemetry/{id})
// Creating a record with segmented UTC inputs (POST /api/telemetry) and client-side invalid calendar date validation (Feb 30)
// Deleting a record (DELETE /api/telemetry/{id})

import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import axios from 'axios';
import TelemetryApp from '../TelemetryApp.vue';

vi.mock('axios');

const samplePage1 = {
    data: [
        {
            id: 1,
            satelliteId: 'SAT-001',
            altitude: 550.5,
            velocity: 7.661,
            status: 'nominal',
            recorded_at: '2026-12-31T12:00:00Z',
        },
        {
            id: 2,
            satelliteId: 'SAT-002',
            altitude: 410.25,
            velocity: 7.812,
            status: 'critical',
            recorded_at: '2026-12-31T12:05:00Z',
        },
    ],
    current_page: 1,
    last_page: 3,
    prev_page_url: null,
    next_page_url: 'http://localhost/api/telemetry?page=2',
};

describe('TelemetryApp.vue', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        axios.get.mockResolvedValue({ data: samplePage1 });
    });

    it('renders spinner while loading and then displays formatted rows and status classes', async () => {
        let resolveGet;
        axios.get.mockReturnValueOnce(new Promise((resolve) => { resolveGet = resolve; }));

        const wrapper = mount(TelemetryApp);
        await wrapper.vm.$nextTick();

        // Spinner visible while pending
        expect(wrapper.find('.spinner').exists()).toBe(true);

        resolveGet({ data: samplePage1 });
        await flushPromises();

        expect(wrapper.find('.spinner').exists()).toBe(false);
        expect(wrapper.text()).toContain('SAT-001');
        expect(wrapper.text()).toContain('550.50');
        expect(wrapper.text()).toContain('7.66');
        expect(wrapper.find('td.status-nominal').exists()).toBe(true);
        expect(wrapper.find('td.status-critical').exists()).toBe(true);
        expect(wrapper.text()).toContain('Page 1 of 3');
    });

    it('filters by satelliteId and status and resets filters', async () => {
        const wrapper = mount(TelemetryApp);
        await flushPromises();

        await wrapper.find('input[placeholder="Filter Satellite ID..."]').setValue('SAT-002');
        await wrapper.find('select').setValue('critical');
        await wrapper.find('form').trigger('submit.prevent');
        await flushPromises();

        expect(axios.get).toHaveBeenLastCalledWith('/api/telemetry', {
            params: {
                page: 1,
                sort: 'recorded_at',
                direction: 'desc',
                satelliteId: 'SAT-002',
                status: 'critical',
            },
        });

        const resetLink = wrapper.findAll('a').find((a) => a.text() === 'Reset');
        await resetLink.trigger('click.prevent');
        await flushPromises();

        expect(axios.get).toHaveBeenLastCalledWith('/api/telemetry', {
            params: {
                page: 1,
                sort: 'recorded_at',
                direction: 'desc',
            },
        });
    });

    it('toggles column sorting and pagination', async () => {
        const wrapper = mount(TelemetryApp);
        await flushPromises();

        const altitudeHeader = wrapper.findAll('th a').find((a) => a.text().includes('Altitude'));
        await altitudeHeader.trigger('click.prevent');
        await flushPromises();

        expect(altitudeHeader.text()).toContain('↑');
        expect(axios.get).toHaveBeenLastCalledWith('/api/telemetry', {
            params: { page: 1, sort: 'altitude', direction: 'asc' },
        });

        // Flip direction to desc
        await altitudeHeader.trigger('click.prevent');
        await flushPromises();
        expect(altitudeHeader.text()).toContain('↓');

        // Go to page 2
        const nextLink = wrapper.findAll('a').find((a) => a.text().includes('Next'));
        await nextLink.trigger('click.prevent');
        await flushPromises();

        expect(axios.get).toHaveBeenLastCalledWith('/api/telemetry', {
            params: { page: 2, sort: 'altitude', direction: 'desc' },
        });
    });

    it('opens single record view and returns to list', async () => {
        axios.get
            .mockResolvedValueOnce({ data: samplePage1 })
            .mockResolvedValueOnce({ data: samplePage1.data[0] });

        const wrapper = mount(TelemetryApp);
        await flushPromises();

        const viewLink = wrapper.findAll('tbody a').find((a) => a.text() === 'View');
        await viewLink.trigger('click.prevent');
        await flushPromises();

        expect(axios.get).toHaveBeenLastCalledWith('/api/telemetry/1');
        expect(wrapper.text()).toContain('Telemetry Record #1');

        const backLink = wrapper.findAll('a').find((a) => a.text() === 'Back to List');
        await backLink.trigger('click.prevent');
        expect(wrapper.find('table thead').exists()).toBe(true);
    });

    it('validates invalid calendar dates client-side and submits valid segmented UTC records', async () => {
        axios.post.mockResolvedValueOnce({ data: { id: 99 } });

        const wrapper = mount(TelemetryApp);
        await flushPromises();

        const addLink = wrapper.findAll('a').find((a) => a.text().includes('+ Add Record'));
        await addLink.trigger('click.prevent');

        const inputs = wrapper.findAll('form input');
        // inputs: [satelliteId, altitude, velocity, year, month, day, hour, minute, second]
        await inputs[0].setValue('SAT-010');
        await inputs[1].setValue(500);
        await inputs[2].setValue(7.5);
        await inputs[3].setValue(2026);
        await inputs[4].setValue(2);
        await inputs[5].setValue(30); // Invalid Feb 30

        await wrapper.find('form').trigger('submit.prevent');
        expect(axios.post).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('The selected calendar date is invalid');

        // Fix day to Feb 28 and submit
        await inputs[5].setValue(28);
        await wrapper.find('form').trigger('submit.prevent');
        await flushPromises();

        expect(axios.post).toHaveBeenCalledWith('/api/telemetry', expect.objectContaining({
            satelliteId: 'SAT-010',
            altitude: 500,
            velocity: 7.5,
            year: 2026,
            month: 2,
            day: 28,
        }));
        expect(wrapper.text()).toContain('Record created.');
    });

    it('deletes a record after confirmation', async () => {
        vi.spyOn(window, 'confirm').mockReturnValueOnce(true);
        axios.delete.mockResolvedValueOnce({ status: 204 });

        const wrapper = mount(TelemetryApp);
        await flushPromises();

        const deleteBtn = wrapper.find('tbody button');
        await deleteBtn.trigger('click');
        await flushPromises();

        expect(axios.delete).toHaveBeenCalledWith('/api/telemetry/1');
        expect(wrapper.text()).toContain('Record deleted.');
    });
});
