import type { User } from "./models";

export interface ApiMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from?: number | null;
  to?: number | null;
}

export interface PaginatedResponse<T> {
  data: T[];
  meta: ApiMeta;
  links?: {
    first?: string | null;
    last?: string | null;
    prev?: string | null;
    next?: string | null;
  };
}

export interface ApiResource<T> {
  data: T;
}

export interface ApiErrorPayload {
  message: string;
  errors?: Record<string, string[]>;
}

export interface LoginPayload {
  email: string;
  password: string;
  remember?: boolean;
}

export interface AuthMeResponse {
  user: User;
}

export interface ListQueryParams {
  page?: number;
  per_page?: number;
  search?: string;
  status?: string;
  branch_id?: number | string;
  mine?: boolean | number | string;
  [key: string]: string | number | boolean | undefined;
}
