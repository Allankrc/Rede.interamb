-- Execute este script no SQL Editor do Supabase
CREATE EXTENSION IF NOT EXISTS postgis;

CREATE TABLE public.profiles (
  id UUID REFERENCES auth.users(id) ON DELETE CASCADE PRIMARY KEY,
  username TEXT UNIQUE NOT NULL CHECK (char_length(username) BETWEEN 3 AND 30),
  created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE TABLE public.trees (
  id UUID DEFAULT gen_random_uuid() PRIMARY KEY,
  user_id UUID REFERENCES public.profiles(id) ON DELETE CASCADE NOT NULL,
  species_name TEXT NOT NULL CHECK (char_length(species_name) BETWEEN 2 AND 100),
  description TEXT CHECK (char_length(description) <= 500),
  photo_url TEXT NOT NULL,
  city TEXT NOT NULL CHECK (city IN ('Natal', 'Parnamirim', 'Macaíba', 'Extremoz')),
  latitude DOUBLE PRECISION NOT NULL,
  longitude DOUBLE PRECISION NOT NULL,
  location GEOGRAPHY(Point, 4326) GENERATED ALWAYS AS (
    ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography
  ) STORED,
  created_at TIMESTAMPTZ DEFAULT NOW(),

  -- Trava Geográfica: Natal, Parnamirim, Macaíba e Extremoz
  CONSTRAINT check_rmn_bounds CHECK (
    latitude BETWEEN -6.0500 AND -5.6000 AND
    longitude BETWEEN -35.4800 AND -35.1500
  )
);

CREATE INDEX trees_location_idx ON public.trees USING GIST (location);

ALTER TABLE public.profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.trees ENABLE ROW LEVEL SECURITY;

CREATE POLICY "Leitura pública de perfis" ON public.profiles FOR SELECT USING (true);
CREATE POLICY "Inserir próprio perfil" ON public.profiles FOR INSERT WITH CHECK (auth.uid() = id);

CREATE POLICY "Leitura pública de árvores" ON public.trees FOR SELECT USING (true);
CREATE POLICY "Cadastrar própria árvore" ON public.trees FOR INSERT WITH CHECK (auth.uid() = user_id);
CREATE POLICY "Usuário A só edita suas próprias árvores" ON public.trees FOR UPDATE USING (auth.uid() = user_id) WITH CHECK (auth.uid() = user_id);
CREATE POLICY "Usuário A só deleta suas próprias árvores" ON public.trees FOR DELETE USING (auth.uid() = user_id);

INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
VALUES ('tree-photos', 'tree-photos', true, 2097152, ARRAY['image/jpeg', 'image/png', 'image/webp']);

CREATE POLICY "Fotos públicas" ON storage.objects FOR SELECT USING (bucket_id = 'tree-photos');
CREATE POLICY "Upload na própria pasta" ON storage.objects FOR INSERT WITH CHECK (
  bucket_id = 'tree-photos' AND auth.uid()::text = (storage.foldername(name))[1]
);
CREATE POLICY "Deletar própria foto" ON storage.objects FOR DELETE USING (
  bucket_id = 'tree-photos' AND auth.uid()::text = (storage.foldername(name))[1]
);
