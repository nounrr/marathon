export type User = {
  id: string;
  name: string;
  email: string;
  email_verified: boolean;
  phone: string | null;
  phone_verified: boolean;
  locale: string;
  country: string | null;
  avatar: string | null;
  notification_prefs: { marketing: boolean; chat: boolean; reminders: boolean };
  roles: string[];
};

export type EmergencyContact = { name: string; phone: string };

export type Participant = {
  id: string;
  first_name: string;
  last_name: string;
  birth_date: string | null;
  gender: 'm' | 'f' | null;
  nationality: string | null;
  city: string | null;
  club: string | null;
  emergency_contact: EmergencyContact | null;
  is_self: boolean;
};

export type RaceOption = { key: string; name: string; price_cents: number };

export type Race = {
  id: string;
  name: string;
  slug: string;
  distance_m: number;
  starts_at: string;
  min_age: number;
  max_age: number | null;
  is_kids: boolean;
  /** Photo importée par l'admin ; sinon, photo par défaut de l'app. */
  image_url: string | null;
  capacity: number;
  remaining: number;
  is_full: boolean;
  registration_open: boolean;
  registration_closes_at: string;
  price: { label: string; amount_cents: number; ends_at: string } | null;
  currency: string;
  options: RaceOption[];
  requires_certificate: boolean;
  transfer_fee_cents: number;
  transfer_deadline_at: string | null;
};

export type RegistrationStatus =
  'draft' | 'pending_payment' | 'paid' | 'confirmed' | 'cancelled' | 'refunded' | 'transferred';

export type Registration = {
  id: string;
  status: RegistrationStatus;
  order_id: string;
  race: {
    id: string;
    name: string;
    distance_m: number;
    starts_at: string;
    is_kids: boolean;
    requires_certificate: boolean;
  };
  participant: Participant;
  price_cents: number;
  bib_number: number | null;
  start_wave: string | null;
  target_time: string | null;
  tshirt_size: string | null;
  options: string[];
  kit_collected: boolean;
  certificate: {
    status: 'uploaded' | 'approved' | 'rejected';
    reject_reason: string | null;
    url: string | null;
  } | null;
  qr_token: string | null;
  can_transfer: boolean;
};

export type Order = {
  id: string;
  kind: 'registration' | 'transfer';
  status: 'pending_payment' | 'paid' | 'expired' | 'cancelled' | 'refunded';
  total_cents: number;
  discount_cents: number;
  currency: string;
  promo_code: string | null;
  expires_at: string | null;
  paid_at: string | null;
  has_receipt: boolean;
  registrations: Registration[];
};

export type OrderItemInput = {
  race_id: string;
  participant_id: string;
  tshirt_size?: string | null;
  target_time?: string | null;
  options?: string[];
  parental_consent?: boolean;
  parental_consent_name?: string | null;
};

export type IncomingTransfer = {
  id: string;
  status: string;
  to_email: string;
  fee_cents: number;
  from_name: string;
  race: { id: string; name: string; starts_at: string };
};

export type Shift = { id: string; name: string; starts_at: string; ends_at: string };

export type VolunteerProfile = {
  id: string;
  status: 'applied' | 'approved' | 'rejected' | 'assigned';
  birth_date: string | null;
  languages: string[];
  skills: string[];
  tshirt_size: string | null;
  diet: string | null;
  emergency_contact: EmergencyContact | null;
  points: number;
  shifts: Shift[];
  has_certificate: boolean;
};

export type Coverage = {
  present: number;
  assigned: number;
  required: number;
  level: 'green' | 'orange' | 'red';
};

export type VolunteerGroup = {
  id: string;
  name: string;
  description: string | null;
  zone: string | null;
  meeting_point: string | null;
  lat: number | null;
  lng: number | null;
  color: string;
  shift: Shift;
  my_role: 'member' | 'lead';
  chat_channel_id: string | null;
  leads: { id: string; name: string; avatar: string | null; phone: string | null }[];
  members: { id: string; name: string; role: 'member' | 'lead'; languages: string[] }[];
  coverage: Coverage | null;
};

export type TaskStatus = 'todo' | 'in_progress' | 'done';

export type Task = {
  id: string;
  group_id: string;
  title: string;
  description: string | null;
  starts_at: string | null;
  ends_at: string | null;
  priority: 'low' | 'normal' | 'high';
  status: TaskStatus;
  for_whole_group: boolean;
  assignees: { id: string; name: string; done: boolean }[];
};

export type Attendance = {
  coverage: Coverage;
  members: {
    id: string;
    name: string;
    role: 'member' | 'lead';
    status: 'absent' | 'present' | 'left';
    checked_in_at: string | null;
    checked_out_at: string | null;
  }[];
};

export type ChatMessage = {
  id: string;
  channel_id: string;
  user: { id: string; name: string; avatar: string | null };
  type: 'text' | 'image' | 'audio' | 'poll';
  body: string | null;
  deleted: boolean;
  attachment_url: string | null;
  duration: number | null;
  poll: {
    options: { text: string; votes: number }[];
    total: number;
    my_vote: number | null;
  } | null;
  reply_to: { id: string; user_name: string; body: string | null } | null;
  is_pinned: boolean;
  is_urgent: boolean;
  created_at: string;
};

export type ChatChannel = {
  id: string;
  type: 'public' | 'race' | 'parents' | 'volunteers' | 'group' | 'announcement';
  name: string;
  group_id: string | null;
  color: string | null;
  is_archived: boolean;
  unread_count: number;
  muted: boolean;
  can_write: boolean;
  can_moderate: boolean;
  pinned_message: ChatMessage | null;
};

export type Post = {
  id: string;
  type: 'news' | 'alert' | 'sponsor' | 'reminder';
  title: string;
  body: string | null;
  image_url: string | null;
  video_url: string | null;
  link: string | null;
  promo_code: string | null;
  sponsor_name: string | null;
  placement: 'feed' | 'banner';
  published_at: string | null;
  expires_at: string | null;
};

export type Feed = { alert: Post | null; items: Post[]; banners: Record<string, Post[]> };

export type Data<T> = { data: T };

/** Fichier choisi sur le téléphone (photo, PDF, message vocal). */
export type LocalFile = { uri: string; name: string; type: string; file?: File };
