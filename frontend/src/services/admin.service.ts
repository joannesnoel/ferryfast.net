import api from './api';
import type {
  ApiResponse,
  PaginatedResponse,
  Operator,
  PlatformCommission,
  CreateOperatorForm,
  UpdateFeeConfigForm,
  OperatorFeeConfig,
} from '@/types';

export interface DashboardStats {
  operators: {
    total: number;
    active: number;
    new: number;
  };
  bookings: {
    total: number;
    growth: number;
  };
  revenue: {
    total: number;
    growth: number;
    currency: string;
  };
  passengers: {
    total: number;
  };
  commissions: {
    pending: number;
    collected: number;
  };
  users: {
    total: number;
    passengers: number;
  };
}

export interface RecentBooking {
  id: number;
  reference: string;
  operator: string;
  route: string;
  passengers: number;
  amount: string;
  platform_fee: string;
  status: string;
  created_at: string;
}

export interface RecentOperator {
  id: number;
  name: string;
  slug: string;
  status: string;
  created_at: string;
}

export interface ChartData {
  bookings_trend: {
    labels: string[];
    bookings: number[];
    passengers: number[];
  };
  revenue_trend: {
    labels: string[];
    gross: number[];
    commission: number[];
  };
  operator_performance: {
    id: number;
    name: string;
    bookings: number;
    revenue: number;
    commission: number;
  }[];
}

export interface DashboardData {
  stats: DashboardStats;
  recent_bookings: RecentBooking[];
  recent_operators: RecentOperator[];
  charts: ChartData;
}

/** Shape of GET /admin/operators/{id}/stats */
export interface OperatorStats {
  summary: {
    bookings: number;
    revenue: number;
    passengers: number;
    platform_fees: number;
  };
  bookings_by_day: {
    labels: string[];
    bookings: number[];
    revenue: number[];
  };
  top_routes: { id: number; name: string | null; bookings: number; passengers: number; revenue: number | string }[];
  counts: { vessels: number; ports: number; routes: number; staff: number };
}

export const adminService = {
  // Dashboard
  async getDashboard(period = 30): Promise<DashboardData> {
    const response = await api.get<ApiResponse<DashboardData>>('/admin/dashboard', {
      params: { period },
    });
    return response.data.data;
  },

  // Operators
  async getOperators(params?: {
    search?: string;
    status?: string;
    sort_by?: string;
    sort_dir?: string;
    page?: number;
    per_page?: number;
  }): Promise<{ data: Operator[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }> {
    const response = await api.get<ApiResponse<Operator[]> & { meta: { current_page: number; last_page: number; per_page: number; total: number } }>('/admin/operators', { params });
    return { data: response.data.data, meta: response.data.meta };
  },

  async getOperator(id: number): Promise<Operator> {
    const response = await api.get<ApiResponse<Operator>>(`/admin/operators/${id}`);
    return response.data.data;
  },

  async createOperator(data: CreateOperatorForm): Promise<Operator> {
    const response = await api.post<ApiResponse<Operator>>('/admin/operators', data);
    return response.data.data;
  },

  async updateOperator(id: number, data: Partial<CreateOperatorForm>): Promise<Operator> {
    const response = await api.put<ApiResponse<Operator>>(`/admin/operators/${id}`, data);
    return response.data.data;
  },

  async deleteOperator(id: number): Promise<void> {
    await api.delete(`/admin/operators/${id}`);
  },

  async updateOperatorStatus(id: number, status: string): Promise<Operator> {
    const response = await api.put<ApiResponse<Operator>>(`/admin/operators/${id}/status`, { status });
    return response.data.data;
  },

  async getOperatorStats(id: number, period = 30): Promise<OperatorStats> {
    const response = await api.get<ApiResponse<OperatorStats>>(`/admin/operators/${id}/stats`, {
      params: { period },
    });
    return response.data.data;
  },

  // Fee Configuration
  async getDefaultFeeConfig(): Promise<OperatorFeeConfig> {
    const response = await api.get<ApiResponse<OperatorFeeConfig>>('/admin/fee-config/default');
    return response.data.data;
  },

  async updateDefaultFeeConfig(data: UpdateFeeConfigForm): Promise<OperatorFeeConfig> {
    const response = await api.put<ApiResponse<OperatorFeeConfig>>('/admin/fee-config/default', data);
    return response.data.data;
  },

  async updateOperatorFeeConfig(operatorId: number, data: UpdateFeeConfigForm): Promise<OperatorFeeConfig> {
    const response = await api.put<ApiResponse<OperatorFeeConfig>>(
      `/admin/fee-config/${operatorId}`,
      data
    );
    return response.data.data;
  },

  // Commissions
  async getCommissions(params?: {
    operator_id?: number;
    status?: string;
    from_date?: string;
    to_date?: string;
    page?: number;
    per_page?: number;
  }): Promise<PaginatedResponse<PlatformCommission>> {
    const response = await api.get<PaginatedResponse<PlatformCommission>>('/admin/commissions', {
      params,
    });
    return response.data;
  },

  async getCommissionsSummary(): Promise<{
    total_pending: number;
    total_collected: number;
    by_operator: { operator_id: number; operator_name: string; amount: number }[];
  }> {
    const response = await api.get<
      ApiResponse<{
        total_pending: number;
        total_collected: number;
        by_operator: { operator_id: number; operator_name: string; amount: number }[];
      }>
    >('/admin/commissions/summary');
    return response.data.data;
  },

  async collectCommission(id: number): Promise<PlatformCommission> {
    const response = await api.put<ApiResponse<PlatformCommission>>(
      `/admin/commissions/${id}/collect`
    );
    return response.data.data;
  },
};
