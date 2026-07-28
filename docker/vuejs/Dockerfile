FROM node:24.12.0-alpine

WORKDIR /app

COPY vuejs-app/package*.json ./

RUN npm install

COPY vuejs-app .

COPY docker/vuejs/*.sh /usr/local/bin/

RUN chmod +x /usr/local/bin/*.sh

EXPOSE 5173